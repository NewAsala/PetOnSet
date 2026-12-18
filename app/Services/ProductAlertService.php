<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductAlertNotification;

class ProductAlertService
{
    public function checkLowStock(Product $product): void
    {
        $users = User::role(RoleEnum::ADMIN)->get();

        if ($users->isEmpty()) {
            return;
        }

        $key = 'low-stock-'.$product->id;

        if ((int) $product->stock_quantity > (int) $product->min_stock) {
            foreach ($users as $user) {
                $user->notifications()
                    ->get()
                    ->filter(fn ($notification) => data_get($notification->data, 'alert_key') === $key)
                    ->each(function ($notification) {
                        if ($notification->read_at === null) {
                            $notification->markAsRead();
                        }
                    });
            }

            return;
        }

        $alert = [
            'alert_key' => $key,
            'type' => 'low_stock',
            'product_id' => $product->id,
            'title' => 'Low stock alert',
            'message' => $product->name.' — '.$product->stock_quantity.' / '.$product->min_stock,
            'url' => route('inventory-alerts.index', [
                'locale' => app()->getLocale(),
                'tab' => 'low-stock',
                'product' => $product->id,
            ]),
        ];

        foreach ($users as $user) {
            $existingNotification = $user->notifications()
                ->get()
                ->first(fn ($notification) => data_get($notification->data, 'alert_key') === $key);

            if ($existingNotification) {
                $existingNotification->data = $alert;
                $existingNotification->read_at = null;
                $existingNotification->save();
            } else {
                $user->notify(new ProductAlertNotification($alert));
            }
        }
    }
}
