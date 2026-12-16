
@extends('layouts.app')

@section('content')

@php
    $saleStatusLabel = match ($sale->status) {
        'Paid' => __('dashboard.paid'),
        'Partially Paid' => __('dashboard.partially_paid'),
        'Unpaid' => __('dashboard.unpaid'),
        'Pending' => __('dashboard.pending'),
        'Hold' => __('dashboard.sale_status_hold'),
        'Canceled' => __('dashboard.sale_status_canceled'),
        'Completed' => __('dashboard.completed'),
        default => $sale->status ?? __('dashboard.unknown'),
    };

    $paymentMethodLabel = fn ($method) => match ($method) {
        'Cash' => __('dashboard.cash'),
        'By_Whish' => __('dashboard.by_whish'),
        default => $method ?? '-',
    };

    // USD is the base currency.
    $exchangeRate = (string) $sale->exchange_rate;

    $remainingUSD = (string) ($sale->remaining_amount ?? '0');

    // Calculate the remaining LBP and round UP to the nearest 1,000.
    $remainingLBP = '0';

    if (
        bccomp($remainingUSD, '0', 8) > 0 &&
        bccomp($exchangeRate, '0', 6) > 0
    ) {
        $exactLBP = bcmul($remainingUSD, $exchangeRate, 2);

        $thousands = bcdiv($exactLBP, '1000', 0);

        $roundedLBP = bcmul($thousands, '1000', 0);

        if (bccomp($exactLBP, $roundedLBP, 2) > 0) {
            $roundedLBP = bcadd($roundedLBP, '1000', 0);
        }

        $remainingLBP = $roundedLBP;
    }

    $payments = $sale->payments ?? collect();
    $adjustments = $sale->adjustments ?? collect();
@endphp

<div class="container-fluid py-5">

    {{-- Actions --}}
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">

        <div>
            <h4 class="mb-1">{{ __('dashboard.sales_invoice') }}</h4>

            <p class="text-muted mb-0">
                {{ __('dashboard.invoice_number') }} #{{ $sale->invoice_number }}
            </p>
        </div>

        <div class="d-flex gap-2">

            <a href="{{ route('sale.create') }}" class="btn btn-success">
                <i class="fas fa-plus me-1"></i>
                {{ __('dashboard.new_sale') }}
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="btn btn-primary">
                <i class="fas fa-print me-1"></i>
                {{ __('dashboard.print_invoice') }}
            </button>

            <a href="{{ route('sale.index') }}" class="btn btn-secondary">
                {{ __('dashboard.back_to_sales') }}
            </a>

        </div>

    </div>

    @if(session('success'))
        <div class="alert alert-success no-print">
            {{ session('success') }}
        </div>
    @endif

    {{-- Printable Receipt --}}
    <div class="receipt-wrapper">

        <div class="receipt" id="receipt">

            {{-- Store Header --}}
            <div class="text-center mb-3">

                <h3 class="fw-bold mb-1">PET ON SET</h3>

                <p class="mb-1">
                    {{ __('dashboard.business_tagline') }}
                </p>

                <p class="mb-0 small">
                    {{ __('dashboard.thank_you_shopping') }}
                </p>

            </div>

            <hr>

            {{-- Invoice Details --}}
            <div class="invoice-details small">

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.invoice_label') }}</span>
                    <strong>{{ $sale->invoice_number }}</strong>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.date_label') }}</span>
                    <span>{{ $sale->created_at->format('d/m/Y') }}</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.time_label') }}</span>
                    <span>{{ $sale->created_at->format('h:i A') }}</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.customer_label') }}</span>
                    <span>
                        {{ $sale->customer?->name ?? __('dashboard.walk_in_customer') }}
                    </span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.cashier_label') }}</span>
                    <span>{{ $sale->user?->name ?? '-' }}</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.exchange_rate') }}</span>
                    <strong>
                        1 USD = {{ number_format((float) $exchangeRate, 0) }} LBP
                    </strong>
                </div>

            </div>

            <hr>

            {{-- Products --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.products') }}
            </h6>

            <table class="table table-sm receipt-table">

                <thead>
                    <tr>
                        <th>{{ __('dashboard.item') }}</th>
                        <th class="text-center">{{ __('dashboard.qty') }}</th>
                        <th class="text-end">
                            {{ __('dashboard.price') }} (USD)
                        </th>
                        <th class="text-end">
                            {{ __('dashboard.total') }} (USD)
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($sale->saleItems as $item)

                        <tr>
                            <td>
                                {{ $item->product?->name ?? __('dashboard.deleted_product') }}

                                @if($item->discount > 0)
                                    <small class="d-block">
                                        {{ __('dashboard.discount_label') }}
                                        {{ number_format($item->discount, 2) }} USD
                                    </small>
                                @endif
                            </td>

                            <td class="text-center">
                                {{ $item->quantity }}
                            </td>

                            <td class="text-end">
                                {{ number_format($item->price, 2) }}
                            </td>

                            <td class="text-end">
                                {{ number_format($item->total, 2) }}
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

            <hr>

            {{-- Invoice Totals --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.invoice_summary') }}
            </h6>

            <div class="receipt-totals">

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.subtotal') }}:</span>
                    <span>{{ number_format($sale->subtotal, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.discount_label') }}:</span>
                    <span>{{ number_format($sale->discount, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>{{ __('dashboard.total') }}:</span>
                    <span>{{ number_format($sale->total, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between mt-2">
                    <span>{{ __('dashboard.total_in_lbp') }}:</span>

                    <strong>
                        {{ number_format(
                            (float) bcmul((string) $sale->total, $exchangeRate, 2),
                            0
                        ) }} LBP
                    </strong>
                </div>

            </div>

            <hr>

            {{-- Payment History --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.payment_history') }}
            </h6>

            @if($payments->isNotEmpty())

                @foreach($payments as $payment)

                    <div class="payment-entry border rounded p-2 mb-2">

                        <div class="d-flex justify-content-between">
                            <strong>
                                {{ __('dashboard.payment') }}
                                #{{ $loop->iteration }}
                            </strong>

                            <span class="small text-muted">
                                {{ $payment->payment_date
                                    ? \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y h:i A')
                                    : '-' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_received') }}</span>

                            <strong>
                                {{ number_format((float) $payment->amount, 2) }}
                                {{ $payment->currency }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.exchange_rate') }}</span>

                            <span>
                                @if($payment->currency === 'LBP')
                                    {{ number_format((float) $payment->exchange_rate, 0) }}
                                    LBP
                                @else
                                    1 USD
                                @endif
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_in_usd') }}</span>

                            <span>
                                {{ number_format((float) $payment->amount_usd, 8) }}
                                USD
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.applied_to_invoice') }}</span>

                            <span>
                                {{ number_format(
                                    (float) ($payment->applied_amount_usd ?? $payment->amount_usd),
                                    8
                                ) }} USD
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.payment_method_colon') }}</span>

                            <span>
                                {{ $paymentMethodLabel($payment->payment_method) }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.received_by') }}</span>

                            <span>
                                {{ $payment->creator?->name ?? '-' }}
                            </span>
                        </div>

                    </div>

                @endforeach

            @else

                <p class="text-muted small">
                    {{ __('dashboard.no_payments_recorded') }}
                </p>

            @endif

            <hr>

            {{-- Rounding Adjustments --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.rounding_adjustments') }}
            </h6>

            @if($adjustments->isNotEmpty())

                @foreach($adjustments as $adjustment)

                    <div class="border rounded p-2 mb-2">

                        <div class="d-flex justify-content-between">
                            <strong>
                                {{ $adjustment->type ?? __('dashboard.rounding_adjustment') }}
                            </strong>

                            <span class="small text-muted">
                                {{ $adjustment->created_at?->format('d/m/Y h:i A') ?? '-' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount') }}</span>

                            <strong>
                                {{ number_format((float) ($adjustment->amount ?? 0), 2) }}
                                {{ $adjustment->currency ?? 'USD' }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_in_usd') }}</span>

                            <span>
                                {{ number_format((float) ($adjustment->amount_usd ?? 0), 8) }}
                                USD
                            </span>
                        </div>

                        @if(!empty($adjustment->notes))
                            <div class="small mt-1">
                                {{ $adjustment->notes }}
                            </div>
                        @endif

                        <div class="d-flex justify-content-between small mt-1">
                            <span>{{ __('dashboard.recorded_by') }}</span>
                            <span>{{ $adjustment->creator?->name ?? '-' }}</span>
                        </div>

                    </div>

                @endforeach

            @else

                <p class="text-muted small">
                    {{ __('dashboard.no_rounding_adjustments') }}
                </p>

            @endif

            <hr>

            {{-- Payment Summary --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.payment_summary') }}
            </h6>

            <div class="receipt-totals">

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.total_paid') }}:</span>

                    <strong>
                        {{ number_format($sale->paid, 8) }} USD
                    </strong>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.remaining_label') }}:</span>

                    <strong>
                        {{ number_format($sale->remaining_amount, 8) }} USD
                    </strong>
                </div>

                @if(bccomp($remainingUSD, '0', 8) > 0)

                    <div class="d-flex justify-content-between mt-2">
                        <span>{{ __('dashboard.remaining_in_lbp') }}:</span>

                        <strong>
                            {{ number_format((float) $remainingLBP, 0) }} LBP
                        </strong>
                    </div>

                    <small class="text-muted d-block mt-1">
                        {{ __('dashboard.rounded_up_to_nearest_1000') }}
                    </small>

                @endif

                <div class="d-flex justify-content-between mt-2">
                    <span>{{ __('dashboard.status_colon') }}</span>

                    <strong>{{ $saleStatusLabel }}</strong>
                </div>

            </div>

            <hr>

            {{-- Footer --}}
            <div class="text-center small mt-3">

                <p class="fw-bold mb-1">
                    {{ __('dashboard.thank_you') }}
                </p>

                <p class="mb-0">
                    {{ __('dashboard.hope_to_see_again') }}
                </p>

                <p class="mb-0">PET ON SET</p>

            </div>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const saleId = @json($sale->id);
    const createSaleUrl = @json(route('sale.create'));

    const printKey = `sale_printed_${saleId}`;

    let automaticPrinting = false;

    // Prevent automatic printing again when refreshing the invoice.
    if (!sessionStorage.getItem(printKey)) {

        automaticPrinting = true;

        sessionStorage.setItem(printKey, '1');

        setTimeout(function () {
            window.print();
        }, 700);
    }

    // After closing the automatic print dialog, start a new sale.
    window.addEventListener('afterprint', function () {

        if (automaticPrinting) {
            window.location.href = createSaleUrl;
        }

    });

});
</script>

@endsection
