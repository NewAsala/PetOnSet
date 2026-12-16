<?php

namespace App\Services;

use App\Models\Setting;
use RuntimeException;

class ExchangeRateService
{
    public function current(): string
    {
        $rate = Setting::getValue('usd_to_lbp');

        if (
            $rate === null ||
            !is_numeric($rate) ||
            bccomp((string) $rate, '0', 6) <= 0
        ) {
            throw new RuntimeException(
                'Exchange rate is missing or invalid.'
            );
        }

        return (string) $rate;
    }

    public function convertToUSD(
        string $amount,
        string $currency,
        string $exchangeRate
    ): string {
        if ($currency === 'USD') {
            return bcadd($amount, '0', 8);
        }

        if ($currency === 'LBP') {
            return bcdiv($amount, $exchangeRate, 8);
        }

        throw new RuntimeException('Unsupported currency.');
    }

    public function convertToLBP(
        string $amountUSD,
        string $exchangeRate
    ): string {
        return bcmul($amountUSD, $exchangeRate, 6);
    }

    /**
     * Round a positive LBP amount UP to the next 1,000.
     */
    public function roundLBPUpToThousand(string $amount): string
    {
        if (bccomp($amount, '0', 6) <= 0) {
            return '0';
        }

        $thousand = '1000';

        $rounded = bcmul(
            bcdiv($amount, $thousand, 0),
            $thousand,
            0
        );

        if (bccomp($rounded, $amount, 6) < 0) {
            $rounded = bcadd($rounded, $thousand, 0);
        }

        return $rounded;
    }
}
