<?php

namespace App\Services;

use App\Enums\PaidEnum;
use App\Enums\PaymentMethodEnum;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleAdjustment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalePaymentService
{
    public function __construct(
        protected ExchangeRateService $exchangeRateService
    ) {}

    public function registerPayments(
        Sale $sale,
        array $payments
    ): Sale {
        return DB::transaction(function () use ($sale, $payments) {

            $sale = Sale::whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            $exchangeRate = $this->exchangeRateService->current();

            // Calculate the amount already applied to this invoice.
            $totalPaid = (string) $sale->payments()
                ->sum('applied_amount_usd');

            $totalPaid = bcadd($totalPaid, '0', 8);

            $remaining = bcsub(
                (string) $sale->total,
                $totalPaid,
                8
            );

            if (bccomp($remaining, '0', 8) <= 0) {
                throw new InvalidArgumentException(
                    'This invoice is already fully paid.'
                );
            }

            /*
             * Process USD payments first.
             * This ensures the LBP rounding is calculated
             * against the remaining balance after USD payments.
             */
            usort($payments, function ($a, $b) {
                return ($a['currency'] === 'USD' ? 0 : 1)
                    <=> ($b['currency'] === 'USD' ? 0 : 1);
            });

            foreach ($payments as $data) {

                $amount = (string) $data['amount'];
                $currency = $data['currency'];

                $paymentMethod = $data['payment_method']
                    ?? PaymentMethodEnum::CASH->value;

                if (!in_array($currency, ['USD', 'LBP'], true)) {
                    throw new InvalidArgumentException(
                        'Invalid payment currency.'
                    );
                }

                if (!in_array(
                    $paymentMethod,
                    PaymentMethodEnum::values(),
                    true
                )) {
                    throw new InvalidArgumentException(
                        'Invalid payment method.'
                    );
                }

                if (bccomp($amount, '0', 8) <= 0) {
                    throw new InvalidArgumentException(
                        'Payment amount must be greater than zero.'
                    );
                }

                // LBP must be a whole number.
                if (
                    $currency === 'LBP' &&
                    bccomp(
                        $amount,
                        bcadd($amount, '0', 0),
                        8
                    ) !== 0
                ) {
                    throw new InvalidArgumentException(
                        'LBP amount must be a whole number.'
                    );
                }

                $paymentRate = $currency === 'USD'
                    ? '1'
                    : $exchangeRate;

                $amountUSD = $this->exchangeRateService
                    ->convertToUSD(
                        $amount,
                        $currency,
                        $paymentRate
                    );

                $appliedAmountUSD = $amountUSD;
                $roundingExcessLBP = '0.000000';
                $roundingExcessUSD = '0.00000000';

                /*
                 * If the payment exceeds the remaining balance,
                 * allow it only when it is an LBP rounding excess.
                 */
                if (bccomp($amountUSD, $remaining, 8) > 0) {

                    if ($currency !== 'LBP') {
                        throw new InvalidArgumentException(
                            'Payment exceeds the remaining balance.'
                        );
                    }

                    $exactRemainingLBP = $this->exchangeRateService
                        ->convertToLBP(
                            $remaining,
                            $exchangeRate
                        );

                    $roundedRemainingLBP = $this->exchangeRateService
                        ->roundLBPUpToThousand(
                            $exactRemainingLBP
                        );

                    // Do not accept an amount greater than the
                    // permitted rounded amount.
                    if (
                        bccomp(
                            $amount,
                            $roundedRemainingLBP,
                            6
                        ) > 0
                    ) {
                        throw new InvalidArgumentException(
                            'Payment exceeds the rounded remaining balance.'
                        );
                    }

                    $roundingExcessLBP = bcsub(
                        $amount,
                        $exactRemainingLBP,
                        6
                    );

                    if (bccomp($roundingExcessLBP, '0', 6) <= 0) {
                        throw new InvalidArgumentException(
                            'Payment exceeds the remaining balance.'
                        );
                    }

                    $roundingExcessUSD = bcdiv(
                        $roundingExcessLBP,
                        $exchangeRate,
                        8
                    );

                    // Only the outstanding invoice amount is applied.
                    $appliedAmountUSD = $remaining;
                }

                SalePayment::create([
                    'sale_id' => $sale->id,
                    'amount' => $amount,
                    'currency' => $currency,
                    'exchange_rate' => $paymentRate,
                    'amount_usd' => $amountUSD,
                    'applied_amount_usd' => $appliedAmountUSD,
                    'payment_method' => $paymentMethod,
                    'payment_date' => now(),
                    'created_by' => Auth::id(),
                ]);

                /*
                 * Record the rounding excess separately.
                 * It is not product revenue.
                 */
                if (bccomp($roundingExcessLBP, '0', 6) > 0) {

                    SaleAdjustment::create([
                        'sale_id' => $sale->id,
                        'type' => 'rounding_excess',
                        'amount' => $roundingExcessLBP,
                        'currency' => 'LBP',
                        'exchange_rate' => $exchangeRate,
                        'amount_usd' => $roundingExcessUSD,
                        'notes' => 'Rounding excess from LBP payment.',
                        'created_by' => Auth::id(),
                    ]);
                }

                $totalPaid = bcadd(
                    $totalPaid,
                    $appliedAmountUSD,
                    8
                );

                $remaining = bcsub(
                    (string) $sale->total,
                    $totalPaid,
                    8
                );
            }

            $sale->paid = $totalPaid;
            $sale->remaining_amount = $remaining;

            $paymentMethods = $sale->payments()
                ->whereNotNull('payment_method')
                ->distinct()
                ->pluck('payment_method');

            if ($paymentMethods->isNotEmpty()) {
                $sale->payment_method = $paymentMethods->count() === 1
                    ? $paymentMethods->first()
                    : 'Mixed';
            }

            $sale->status = bccomp($remaining, '0', 8) === 0
                ? PaidEnum::PAID->value
                : PaidEnum::PARTIALLY_PAID->value;

            $sale->save();

            return $sale->fresh([
                'payments',
                'adjustments',
            ]);
        });
    }
}
