<?php

namespace App\Http\Controllers;

use App\Enums\StatusEnum;
use App\Enums\RoleEnum;
use App\Exports\PurchaseOrderExport;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class InventoryAlertsController extends Controller
{
    public function __construct()
    {
        abort_unless(auth()->user()?->hasRole(RoleEnum::ADMIN), 403);
    }

    public function index(Request $request)
    {
        $expiringBatches = ProductBatch::with('product')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date')
            ->get();

        $lowStockProducts = Product::query()
            ->whereRaw('stock_quantity <= min_stock * 1.5')
            ->with(['purchaseItems.purchase.supplier'])
            ->orderByRaw('stock_quantity / NULLIF(min_stock, 0)')
            ->orderBy('name')
            ->get();

        $lowStockProducts->each(function (Product $product) {
            $sold30Days = (int) SaleItem::where('product_id', $product->id)
                ->where('created_at', '>=', now()->subDays(30))
                ->sum('quantity');

            $product->daily_sales_rate = round($sold30Days / 30, 2);
            $product->weekly_sales_rate = round(($sold30Days / 30) * 7, 2);

            $latestPurchaseItem = $product->purchaseItems
                ->sortByDesc(fn ($item) => $item->purchase?->purchase_date ?? $item->created_at)
                ->first();

            $product->supplier = $latestPurchaseItem?->purchase?->supplier;
        });

        return view('dashboard.inventory-alerts.index', [
            'expiringBatches' => $expiringBatches,
            'lowStockProducts' => $lowStockProducts,
            'focusBatchId' => $request->integer('batch'),
            'focusProductId' => $request->integer('product'),
        ]);
    }

    public function writeOff(ProductBatch $batch)
    {
        if ((int) $batch->quantity === 0) {
            return back()->with('success', __('dashboard.batch_already_written_off'));
        }

        if (! $batch->expiry_date || $batch->expiry_date->isAfter(today())) {
            return back()->with('error', __('dashboard.only_expired_batches'));
        }

        DB::transaction(function () use ($batch) {
            $batch = ProductBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $quantity = (int) $batch->quantity;

            if ($quantity === 0) {
                return;
            }

            $batch->update([
                'quantity' => 0,
                'status' => StatusEnum::INACTIVE->value,
            ]);

            $product = Product::whereKey($batch->product_id)->lockForUpdate()->firstOrFail();
            $product->decrement('stock_quantity', min($quantity, (int) $product->stock_quantity));

            StockMovement::create([
                'type' => 'write_off',
                'quantity' => -$quantity,
                'reference_id' => $batch->id,
                'reference_type' => 'product_batch',
                'notes' => 'Expired batch written off',
                'product_id' => $product->id,
                'product_batch_id' => $batch->id,
            ]);
        });

        return back()->with('success', __('dashboard.expired_batch_written_off'));
    }

    public function exportPurchaseOrder(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        $products = Product::whereIn('id', $validated['product_ids'])
            ->with(['purchaseItems.purchase.supplier'])
            ->get();

        $rows = [];

        foreach ($products as $product) {
            $latest = $product->purchaseItems
                ->sortByDesc(fn ($item) => $item->purchase?->purchase_date ?? $item->created_at)
                ->first();
            $supplierId = $latest?->purchase?->supplier_id;

            if (($validated['supplier_id'] ?? null) && (int) $supplierId !== (int) $validated['supplier_id']) {
                return back()->with('error', __('dashboard.same_supplier_required'));
            }

            $rows[] = [
                $product->name,
                $product->sku,
                $product->stock_quantity,
                $product->min_stock,
                max(0, (int) $product->min_stock * 2 - (int) $product->stock_quantity),
                $latest?->purchase?->supplier?->name ?? '',
            ];
        }

        return Excel::download(new PurchaseOrderExport($rows), 'purchase-order.xlsx');
    }
}
