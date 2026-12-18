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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    public function index()
    {
        $sales = Sale::with(['customer', 'user'])
            ->withCount([
                'saleItems',
                'saleItems as sale_items_with_returns_count' => fn ($query) =>
                    $query->whereHas('reversionItems'),
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingPaymentSales = $sales->filter(
            fn (Sale $sale) => $sale->status !== PaidEnum::PAID->value
        )->values();
        $completedPaymentSales = $sales->filter(
            fn (Sale $sale) => $sale->status === PaidEnum::PAID->value
        )->values();

        return view('dashboard.sales.index', compact(
            'pendingPaymentSales',
            'completedPaymentSales'
        ));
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
    
    public function store(
        SaleRequest $request,
        SalePaymentService $paymentService,
        ExchangeRateService $exchangeRateService
    )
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

            $this->createSaleItems($sale, $saleItemsData);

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

    public function edit(Sale $sale, ExchangeRateService $exchangeRateService)
    {
        $this->ensureSaleCanBeEdited($sale);

        $sale->load('saleItems.product');

        $customers = Customer::orderBy('name')->get();
        $exchangeRate = $exchangeRateService->current();
        $products = Product::orderBy('name')->get([
            'id',
            'name',
            'selling_price',
            'stock_quantity',
        ]);
        $items = $sale->saleItems->map(fn ($item) => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'price' => $item->price,
            'discount' => $item->discount,
        ])->all();

        return view('dashboard.sales.edit', compact(
            'sale',
            'customers',
            'exchangeRate',
            'products',
            'items',
        ));
    }

    public function update(
        Request $request,
        Sale $sale,
        SalePaymentService $paymentService
    )
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'discount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'payments' => ['nullable', 'array'],
            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999999',
            ],
            'payments.*.currency' => [
                'required',
                Rule::in(['USD', 'LBP']),
            ],
            'payments.*.payment_method' => [
                'nullable',
                Rule::in(PaymentMethodEnum::values()),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.discount' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
        ]);

        foreach ($data['payments'] ?? [] as $index => $payment) {
            if (
                ($payment['currency'] ?? null) === 'LBP' &&
                bccomp(
                    (string) $payment['amount'],
                    bcadd((string) $payment['amount'], '0', 0),
                    8
                ) !== 0
            ) {
                throw ValidationException::withMessages([
                    "payments.$index.amount" => __('dashboard.lbp_payment_whole_number'),
                ]);
            }
        }

        try {
            DB::transaction(function () use ($sale, $data, $paymentService) {
            $sale = Sale::whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSaleCanBeEdited($sale);

            $sale->load([
                'saleItems.saleItemBatches',
                'saleItems.reversionItems',
            ]);

            foreach ($sale->saleItems as $saleItem) {
                if ($saleItem->reversionItems->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'items' => __('dashboard.sale_with_returns_cannot_be_edited'),
                    ]);
                }

                if (
                    (int) $saleItem->saleItemBatches->sum('quantity')
                    !== (int) $saleItem->quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' => __('dashboard.sale_stock_allocation_invalid'),
                    ]);
                }
            }

            $productIds = collect($data['items'])
                ->pluck('product_id')
                ->merge($sale->saleItems->pluck('product_id'))
                ->unique()
                ->sort()
                ->values();

            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = '0.00';
            $saleItemsData = [];

            foreach ($data['items'] as $item) {
                $product = $products->get((int) $item['product_id']);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => __('dashboard.product_unavailable'),
                    ]);
                }

                $quantity = (int) $item['quantity'];
                $price = (string) $item['price'];
                $itemDiscount = (string) ($item['discount'] ?? '0');
                $itemTotal = bcmul($price, (string) $quantity, 2);

                if (bccomp($itemDiscount, $itemTotal, 2) > 0) {
                    throw ValidationException::withMessages([
                        'items' => __('dashboard.item_discount_exceeds_total'),
                    ]);
                }

                $netItemTotal = bcsub($itemTotal, $itemDiscount, 2);
                $subtotal = bcadd($subtotal, $netItemTotal, 2);

                $saleItemsData[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'price' => $price,
                    'discount' => $itemDiscount,
                    'total' => $netItemTotal,
                ];
            }

            $discount = (string) ($data['discount'] ?? '0');

            if (bccomp($discount, $subtotal, 2) > 0) {
                throw ValidationException::withMessages([
                    'discount' => __('dashboard.invoice_discount_exceeds_subtotal'),
                ]);
            }

            $total = bcsub($subtotal, $discount, 2);
            $paid = bcadd((string) ($sale->paid ?? '0'), '0', 8);

            if (bccomp($paid, $total, 8) > 0) {
                throw ValidationException::withMessages([
                    'discount' => __('dashboard.updated_total_below_paid'),
                ]);
            }

            $batchIds = $sale->saleItems
                ->flatMap(fn ($item) => $item->saleItemBatches->pluck('product_batch_id'))
                ->unique()
                ->values();

            $batches = ProductBatch::whereIn('id', $batchIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($sale->saleItems as $saleItem) {
                $product = $products->get($saleItem->product_id);

                foreach ($saleItem->saleItemBatches as $allocation) {
                    $batch = $batches->get($allocation->product_batch_id);

                    if (
                        !$batch ||
                        (int) $batch->product_id !== (int) $saleItem->product_id
                    ) {
                        throw ValidationException::withMessages([
                            'items' => __('dashboard.sale_stock_allocation_invalid'),
                        ]);
                    }

                    $quantity = (int) $allocation->quantity;
                    $batch->increment('quantity', $quantity);

                    StockMovement::create([
                        'type' => 'sale_edit_restore',
                        'quantity' => $quantity,
                        'reference_id' => $sale->id,
                        'reference_type' => 'sale',
                        'notes' => 'Stock restored while editing sale '
                            . $sale->invoice_number,
                        'product_id' => $saleItem->product_id,
                        'product_batch_id' => $batch->id,
                    ]);
                }

                $product->increment(
                    'stock_quantity',
                    (int) $saleItem->quantity
                );

                $saleItem->saleItemBatches()->delete();
            }

            $sale->saleItems()->delete();

            $remaining = bcsub($total, $paid, 8);
            $status = bccomp($remaining, '0', 8) === 0
                ? PaidEnum::PAID->value
                : (bccomp($paid, '0', 8) > 0
                    ? PaidEnum::PARTIALLY_PAID->value
                    : PaidEnum::UNPAID->value);

            $sale->update([
                'customer_id' => $data['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'remaining_amount' => $remaining,
                'status' => $status,
            ]);

                $this->createSaleItems($sale, $saleItemsData);

                if (!empty($data['payments'])) {
                    $paymentService->registerPayments(
                        $sale,
                        $data['payments']
                    );
                }
            });
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'payments' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('sale.show', $sale)
            ->with('success', __('dashboard.sale_updated_successfully'));
    }

    private function ensureSaleCanBeEdited(Sale $sale): void
    {
        $editableStatuses = [
            PaidEnum::UNPAID->value,
            PaidEnum::PARTIALLY_PAID->value,
        ];

        if ($sale->saleItems()->whereHas('reversionItems')->exists()) {
            abort(403, __('dashboard.sale_with_returns_cannot_be_edited'));
        }

        if (
            $sale->status === PaidEnum::PAID->value ||
            bccomp(
                (string) ($sale->paid ?? '0'),
                (string) ($sale->total ?? '0'),
                8
            ) >= 0
        ) {
            abort(403, __('dashboard.paid_sale_cannot_be_edited'));
        }

        if (!in_array($sale->status, $editableStatuses, true)) {
            abort(403, __('dashboard.sale_cannot_be_edited'));
        }
    }

    private function createSaleItems(Sale $sale, array $saleItemsData): void
    {
        foreach ($saleItemsData as $itemData) {
            $product = $itemData['product'];
            $requiredQuantity = $itemData['quantity'];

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

            $saleItem = $sale->saleItems()->create([
                'product_id' => $product->id,
                'quantity' => $requiredQuantity,
                'price' => $itemData['price'],
                'discount' => $itemData['discount'],
                'total' => $itemData['total'],
            ]);

            $remainingQuantity = $requiredQuantity;

            foreach ($batches as $batch) {
                if ($remainingQuantity <= 0) {
                    break;
                }

                $deductQuantity = min(
                    $remainingQuantity,
                    (int) $batch->quantity
                );

                $saleItem->saleItemBatches()->create([
                    'product_batch_id' => $batch->id,
                    'quantity' => $deductQuantity,
                    'purchase_price' => $batch->purchase_price,
                ]);

                $batch->decrement('quantity', $deductQuantity);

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

            $product->decrement('stock_quantity', $requiredQuantity);
        }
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

        $exchangeRate = (string) $sale->exchange_rate;
        $remainingUSD = (string) ($sale->remaining_amount ?? '0');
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

        return view('dashboard.sales.show', compact(
            'sale',
            'saleStatusLabel',
            'paymentMethodLabel',
            'exchangeRate',
            'remainingUSD',
            'remainingLBP',
            'payments',
            'adjustments',
        ));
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
