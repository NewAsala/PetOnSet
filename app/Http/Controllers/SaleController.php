<?php

namespace App\Http\Controllers;

use App\Enums\PaidEnum;
use App\Enums\StatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Http\Requests\SaleRequest;
use App\Http\Requests\StoreSalePaymentRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Services\SalePaymentService;
use App\Services\ExchangeRateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    public function index()
    {
        $sales = Sale::with(['customer', 'user'])
            ->withCount('saleItems')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('dashboard.sales.index', compact('sales'));
    }

    public function create(ExchangeRateService $exchangeRateService)
    {
        $customers = Customer::orderBy('name')->get();

        $products = Product::where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'barcode',
                'selling_price',
                'stock_quantity',
            ]);

        $invoiceNumber = 'INV-' . now()->format('YmdHis')
            . '-' . strtoupper(Str::random(4));

        $exchangeRate = $exchangeRateService->current();

        return view('dashboard.sales.create',compact('customers', 'products', 'invoiceNumber', 'exchangeRate'));
    }
    
    public function store(SaleRequest $request,SalePaymentService $paymentService,ExchangeRateService $exchangeRateService) 
    {
        $data = $request->validated();

        $sale = DB::transaction(function () use (
            $data,
            $paymentService,
            $exchangeRateService
        ) {

            $subtotal = '0.00';
            $saleItemsData = [];

            /*
            * 1. Retrieve products and calculate invoice subtotal.
            */
            foreach ($data['items'] as $item) {

                $product = Product::whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = (int) $item['quantity'];

                $price = (string) $product->selling_price;

                $itemDiscount = (string) ($item['discount'] ?? '0');

                $itemTotal = bcmul(
                    $price,
                    (string) $quantity,
                    2
                );

                if (bccomp($itemDiscount, $itemTotal, 2) > 0) {
                    throw ValidationException::withMessages([
                        'items' => __('Item discount cannot exceed its total.'),
                    ]);
                }

                $netItemTotal = bcsub(
                    $itemTotal,
                    $itemDiscount,
                    2
                );

                $subtotal = bcadd(
                    $subtotal,
                    $netItemTotal,
                    2
                );

                $saleItemsData[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'price' => $price,
                    'discount' => $itemDiscount,
                    'total' => $netItemTotal,
                ];
            }

            /*
            * 2. Calculate invoice total.
            */
            $discount = (string) ($data['discount'] ?? '0');

            if (bccomp($discount, $subtotal, 2) > 0) {
                throw ValidationException::withMessages([
                    'discount' => __('Discount cannot exceed subtotal.'),
                ]);
            }

            $total = bcsub(
                $subtotal,
                $discount,
                2
            );

            /*
            * 3. Get current exchange rate snapshot.
            */
            $exchangeRate = $exchangeRateService->current();

            /*
            * 4. Create sale initially as unpaid.
            * Payments will be registered through SalePaymentService.
            */
            $sale = Sale::create([
                'invoice_number' => $data['invoice_number'],
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => auth()->id(),

                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,

                'paid' => '0.00000000',
                'remaining_amount' => $total,

                'exchange_rate' => $exchangeRate,

                'payment_method' => PaymentMethodEnum::CASH->value,

                'status' => bccomp($total, '0', 2) === 0
                    ? PaidEnum::PAID->value
                    : PaidEnum::UNPAID->value,
            ]);

            /*
            * 5. Create sale items and deduct stock using FEFO.
            */
            foreach ($saleItemsData as $itemData) {

                $product = $itemData['product'];

                $requiredQuantity = $itemData['quantity'];

                /*
                * Get active, non-expired batches.
                * Earliest expiry date first.
                */
                $batches = ProductBatch::where('product_id', $product->id)
                    ->where('status', StatusEnum::ACTIVE->value)
                    ->where('quantity', '>', 0)
                    ->where(function ($query) {
                        $query->whereNull('expiry_date')
                            ->orWhereDate('expiry_date', '>=', today());
                    })
                    ->orderByRaw('expiry_date IS NULL ASC')
                    ->orderBy('expiry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $availableQuantity = (int) $batches->sum('quantity');

                if ($availableQuantity < $requiredQuantity) {
                    throw ValidationException::withMessages([
                        'items' => __('Insufficient stock for product: :product. Available: :available, Requested: :requested.', [
                            'product' => $product->name,
                            'available' => $availableQuantity,
                            'requested' => $requiredQuantity,
                        ]),
                    ]);
                }

                if ((int) $product->stock_quantity < $requiredQuantity) {
                    throw ValidationException::withMessages([
                        'items' => __('The stock quantity of :product is inconsistent with its available batches. Please review the inventory.', [
                            'product' => $product->name,
                        ]),
                    ]);
                }

                /*
                * Create sale item.
                */
                $saleItem = $sale->saleItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $requiredQuantity,
                    'price' => $itemData['price'],
                    'discount' => $itemData['discount'],
                    'total' => $itemData['total'],
                ]);

                $remainingQuantity = $requiredQuantity;

                /*
                * Deduct from batches using FEFO.
                */
                foreach ($batches as $batch) {

                    if ($remainingQuantity <= 0) {
                        break;
                    }

                    $deductQuantity = min(
                        $remainingQuantity,
                        (int) $batch->quantity
                    );

                    /*
                    * Save the batch used in this sale.
                    * Include purchase_price if it is required
                    * by your sale_item_batches migration.
                    */
                    $saleItem->saleItemBatches()->create([
                        'product_batch_id' => $batch->id,
                        'quantity' => $deductQuantity,
                        'purchase_price' => $batch->purchase_price,
                    ]);

                    $batch->decrement(
                        'quantity',
                        $deductQuantity
                    );

                    StockMovement::create([
                        'type' => 'sale_out',
                        'quantity' => -$deductQuantity,
                        'reference_id' => $sale->id,
                        'reference_type' => 'sale',
                        'notes' => 'Sale invoice: ' . $sale->invoice_number,
                        'product_id' => $product->id,
                        'product_batch_id' => $batch->id,
                    ]);

                    $remainingQuantity -= $deductQuantity;
                }

                $product->decrement(
                    'stock_quantity',
                    $requiredQuantity
                );
            }

            /*
            * 6. Register initial payments, if provided.
            *
            * This is inside the same transaction as the sale and stock.
            */
            $initialPayments = $data['payments'] ?? [];

            if (!empty($initialPayments)) {
                $sale = $paymentService->registerPayments(
                    $sale,
                    $initialPayments
                );
            }

            return $sale;
        });

        return redirect()
            ->route('sale.show', $sale->id)
            ->with('success', 'Sale created successfully.');
    }

    public function show(Sale $sale)
    {
        $sale->load([
            'customer',
            'user',
            'saleItems.product',
            'saleItems.saleItemBatches.productBatch',
            'payments.creator',
            'adjustments.creator',
        ]);

        return view('dashboard.sales.show', compact('sale'));
    }

    public function searchProducts(Request $request)
    {
        $request->validate([
            'search' => ['required', 'string', 'max:255'],
        ]);

        $search = trim($request->search);

        // First: exact barcode match
        $product = Product::where('barcode', $search)
            ->where('stock_quantity', '>', 0)
            ->first();

        // If no barcode match, search by product name
        if ($product) {
            return response()->json([
                'products' => [$this->formatSaleProduct($product)],
            ]);
        }

        $products = Product::where('stock_quantity', '>', 0)
            ->where('barcode', 'like', '%' . $search . '%')
            ->orWhere('name', 'like', '%' . $search . '%')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json([
            'products' => $products->map(
                fn ($product) => $this->formatSaleProduct($product)
            ),
        ]);
    }

    private function formatSaleProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'barcode' => $product->barcode,
            'price' => (float) $product->selling_price,
            'stock' => (int) $product->stock_quantity,
        ];
    }

    public function storePayment(StoreSalePaymentRequest $request,Sale $sale,SalePaymentService $paymentService) 
    {
        try {

            $paymentService->registerPayments(
                $sale,
                $request->validated()['payments']
            );

            return redirect()
                ->back()
                ->with('success', 'Payment registered successfully.');

        } catch (\InvalidArgumentException $e) {

            return back()
                ->withErrors([
                    'payment' => $e->getMessage(),
                ])
                ->withInput();
        }
    }

}
