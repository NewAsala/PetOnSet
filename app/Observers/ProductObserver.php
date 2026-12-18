<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\ProductAlertService;

class ProductObserver
{
    public function updated(Product $product): void
    {
        if (! $product->wasChanged('stock_quantity') && ! $product->wasChanged('min_stock')) {
            return;
        }

        app(ProductAlertService::class)->checkLowStock($product);
    }
}
