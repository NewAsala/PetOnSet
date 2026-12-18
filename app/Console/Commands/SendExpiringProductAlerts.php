<?php

namespace App\Console\Commands;

use App\Enums\RoleEnum;
use App\Models\ProductBatch;
use App\Models\User;
use App\Notifications\ProductAlertNotification;
use Illuminate\Console\Command;

class SendExpiringProductAlerts extends Command
{
    protected $signature = 'products:send-expiry-alerts';

    protected $description = 'Send expiring product batch alerts';

    public function handle(): int
    {
        $users = User::role(RoleEnum::ADMIN)->get();

        if ($users->isEmpty()) {
            return self::SUCCESS;
        }

        $expiryLimit = now()->addMonth()->endOfDay();

        $expiringBatches = ProductBatch::with('product')
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now()->startOfDay(), $expiryLimit])
            ->get();

        foreach ($expiringBatches as $batch) {
            $key = 'batch-expiry-'.$batch->id;

            $this->sendIfMissing($users, $key, [
                'alert_key' => $key,
                'type' => 'expiry',
                'title' => 'Product batch is nearing expiry',
                'message' => ($batch->product?->name ?? 'Product').' ('.$batch->batch_number.')',
                'url' => route('inventory-alerts.index', [
                    'locale' => app()->getLocale(),
                    'tab' => 'expiring',
                    'batch' => $batch->id,
                ]),
            ]);
        }

        return self::SUCCESS;
    }

    private function sendIfMissing($users, string $key, array $alert): void
    {
        foreach ($users as $user) {
            $exists = $user->notifications()
                ->get(['data'])
                ->contains(fn ($notification) => data_get($notification->data, 'alert_key') === $key);

            if (! $exists) {
                $user->notify(new ProductAlertNotification($alert));
            }
        }
    }
}
