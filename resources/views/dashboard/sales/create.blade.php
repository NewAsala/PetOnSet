
@extends('layouts.app')

@section('content')

    @php
        $breadcrumbItems = [
            ['label' => __('dashboard.sales'), 'url' => route('sale.index')],
            ['label' => __('dashboard.create_sale'), 'url' => null],
        ];
    @endphp

    <div class="py-5">

        <div class="row g-4 align-items-center">
            <div class="col">

                @include('components.breadcrumb', [
                    'items' => $breadcrumbItems,
                ])

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                    <div>
                        <h1 class="h3 m-0">
                            {{ __('dashboard.point_of_sale') }}
                        </h1>

                        <p class="text-muted mb-0">
                            {{ __('dashboard.create_sales_invoice') }}
                        </p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>{{ __('dashboard.correct_following_errors') }}</strong>

                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            </div>
        </div>

        <form action="{{ route('sale.store') }}"
              method="POST"
              id="saleForm">

            @csrf

            {{-- Used for frontend calculations only --}}
            <input type="hidden"
                   id="invoice_total_usd"
                   value="0">

            <div class="row g-3">

                {{-- LEFT SIDE: PRODUCTS --}}
                <div class="col-lg-8">

                    {{-- Invoice Information --}}
                    <div class="card mb-3">

                        <div class="card-body">

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label class="form-label">
                                        {{ __('dashboard.invoice_number') }}
                                    </label>

                                    <input
                                        type="text"
                                        name="invoice_number"
                                        class="form-control @error('invoice_number') is-invalid @enderror"
                                        value="{{ old('invoice_number', $invoiceNumber) }}"
                                        required readonly
                                    >

                                    @error('invoice_number')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                </div>

                                <div class="col-md-6">

                                    <label class="form-label">
                                        {{ __('dashboard.customer') }}
                                    </label>

                                    <div class="d-flex gap-2">
                                    <select name="customer_id" id="customer_id" class="form-select">

                                        <option value="">
                                            {{ __('dashboard.walk_in_customer') }}
                                        </option>

                                        @foreach ($customers as $customer)

                                            <option
                                                value="{{ $customer->id }}"
                                                {{ old('customer_id') == $customer->id ? 'selected' : '' }}
                                            >
                                                {{ $customer->name }}
                                            </option>

                                        @endforeach

                                    </select>
                                    <button type="button" class="btn btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
                                        {{ __('dashboard.add') }}
                                    </button>
                                    </div>

                                    @error('customer_id')
                                        <div class="text-danger small">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- Product Search --}}
                    <div class="card mb-3">

                        <div class="card-body">

                            <label class="form-label fw-semibold">
                                {{ __('dashboard.scan_barcode_search_product') }}
                            </label>

                            <div class="input-group input-group-lg">

                                <span class="input-group-text">
                                    <i class="fas fa-barcode"></i>
                                </span>

                                <input
                                    type="text"
                                    id="productSearch"
                                    class="form-control"
                                    placeholder="{{ __('dashboard.scan_barcode_placeholder') }}"
                                    autocomplete="off"
                                    autofocus
                                >

                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    id="searchButton"
                                >
                                    <i class="fas fa-search"></i>
                                </button>

                            </div>

                            <div class="form-text">
                                {{ __('dashboard.scanner_help') }}
                            </div>

                            <div id="searchMessage" class="small mt-2"></div>

                            <div
                                id="searchResults"
                                class="list-group mt-2"
                                style="display:none;"
                            ></div>

                        </div>

                    </div>


                    {{-- Cart --}}
                    <div class="card">

                        <div class="card-header d-flex justify-content-between align-items-center">

                            <h5 class="mb-0">
                                {{ __('dashboard.current_sale') }}
                            </h5>

                            <span class="badge bg-primary" id="itemsCount">
                                {{ __('dashboard.zero_items') }}
                            </span>

                        </div>

                        <div class="card-body p-0">

                            <div class="table-responsive">

                                <table class="table table-hover align-middle mb-0">

                                    <thead class="table-light">

                                        <tr>
                                            <th>{{ __('dashboard.product') }}</th>
                                            <th width="120">{{ __('dashboard.price') }}</th>
                                            <th width="140">{{ __('dashboard.quantity') }}</th>
                                            <th width="120">{{ __('dashboard.discount') }}</th>
                                            <th width="120">{{ __('dashboard.total') }}</th>
                                            <th width="50"></th>
                                        </tr>

                                    </thead>

                                    <tbody id="cartItems">

                                        <tr>

                                            <td colspan="6"
                                                class="text-center text-muted py-5">

                                                <i class="fas fa-shopping-cart fa-2x mb-2"></i>

                                                <p class="mb-0">
                                                    {{ __('dashboard.no_products_added') }}
                                                </p>

                                                <small>
                                                    {{ __('dashboard.scan_or_search_product') }}
                                                </small>

                                            </td>

                                        </tr>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- RIGHT SIDE: ORDER SUMMARY & PAYMENT --}}
                <div class="col-lg-4">

                    {{-- Order Summary --}}
                    <div class="card mb-3">

                        <div class="card-header">
                            <h5 class="mb-0">
                                {{ __('dashboard.order_summary') }}
                            </h5>
                        </div>

                        <div class="card-body">

                            <div class="d-flex justify-content-between mb-3">

                                <span class="text-muted">
                                    {{ __('dashboard.items') }}
                                </span>

                                <strong id="summaryItems">0</strong>

                            </div>

                            <div class="d-flex justify-content-between mb-3">

                                <span class="text-muted">
                                    {{ __('dashboard.subtotal') }}
                                </span>

                                <strong id="subtotal">
                                    0.00 USD
                                </strong>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    {{ __('dashboard.invoice_discount') }} (USD)
                                </label>

                                <input
                                    type="number"
                                    name="discount"
                                    id="invoiceDiscount"
                                    class="form-control"
                                    value="{{ old('discount', 0) }}"
                                    min="0"
                                    step="0.01"
                                >

                                @error('discount')
                                    <div class="text-danger small">
                                        {{ $message }}
                                    </div>
                                @enderror

                            </div>

                            <hr>

                            <div class="d-flex justify-content-between align-items-center">

                                <span class="fw-semibold">
                                    {{ __('dashboard.total') }}
                                </span>

                                <h3 class="mb-0 text-primary" id="total">
                                    0.00 USD
                                </h3>

                            </div>

                        </div>

                    </div>


                    {{-- Payment --}}
                    <div class="card mb-3">

                        <div class="card-header">

                            <h5 class="mb-0">
                                {{ __('dashboard.payment') }}
                            </h5>

                        </div>

                        <div class="card-body">

                            {{-- Exchange Rate --}}
                            <div class="mb-3">

                                <label class="form-label">
                                    Exchange Rate (1 USD = LBP)
                                </label>

                                <input
                                    type="text"
                                    id="exchange_rate"
                                    class="form-control"
                                    value="{{ $exchangeRate }}"
                                    readonly
                                >

                                <small class="text-muted">
                                    Current exchange rate from Settings.
                                </small>

                            </div>


                            <hr>

                            <h6 class="fw-semibold mb-3">
                                Payment in USD
                            </h6>

                            {{-- USD Payment --}}
                            <div class="mb-3">

                                <label for="paid_usd" class="form-label">
                                    Paid Amount (USD)
                                </label>

                                <input
                                    type="number"
                                    id="paid_usd"
                                    class="form-control"
                                    value="{{ old('paid_usd', 0) }}"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                >

                                <label class="form-label mt-2">
                                    Payment Method
                                </label>

                                <select
                                    id="payment_method_usd"
                                    class="form-select"
                                >

                                    @foreach (\App\Enums\PaymentMethodEnum::cases() as $method)

                                        <option
                                            value="{{ $method->value }}"
                                            {{ $method === \App\Enums\PaymentMethodEnum::CASH ? 'selected' : '' }}
                                        >
                                            {{ __('dashboard.' . strtolower($method->value)) }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>


                            <hr>

                            <h6 class="fw-semibold mb-3">
                                Payment in LBP
                            </h6>

                            {{-- LBP Payment --}}
                            <div class="mb-3">

                                <label for="paid_lbp" class="form-label">
                                    Paid Amount (LBP)
                                </label>

                                <input
                                    type="number"
                                    id="paid_lbp"
                                    class="form-control"
                                    value="{{ old('paid_lbp', 0) }}"
                                    min="0"
                                    step="1"
                                    placeholder="0"
                                >

                                <small class="text-muted">
                                    LBP payments must be whole numbers.
                                </small>

                                <label class="form-label mt-2">
                                    Payment Method
                                </label>

                                <select
                                    id="payment_method_lbp"
                                    class="form-select"
                                >

                                    @foreach (\App\Enums\PaymentMethodEnum::cases() as $method)

                                        <option
                                            value="{{ $method->value }}"
                                            {{ $method === \App\Enums\PaymentMethodEnum::CASH ? 'selected' : '' }}
                                        >
                                            {{ __('dashboard.' . strtolower($method->value)) }}
                                        </option>

                                    @endforeach

                                </select>

                            </div>


                            <hr>

                            {{-- Remaining Amount --}}
                            <div class="mb-3">

                                <label class="form-label">
                                    Remaining Amount (USD)
                                </label>

                                <input
                                    type="text"
                                    id="remaining_usd"
                                    class="form-control fw-semibold"
                                    value="0.00"
                                    readonly
                                >

                            </div>

                            <div class="mb-3">

                                <label class="form-label">
                                    Remaining Amount (LBP)
                                </label>

                                <input
                                    type="text"
                                    id="remaining_lbp"
                                    class="form-control fw-semibold"
                                    value="0"
                                    readonly
                                >

                                <small class="text-muted">
                                    Rounded UP to the next 1,000 LBP.
                                </small>

                            </div>


                            <div class="alert alert-info py-2 mb-0">

                                <small>
                                    {{ __('dashboard.payment_status_auto') }}

                                    You can pay using USD, LBP, or both currencies.
                                </small>

                            </div>

                        </div>

                    </div>


                    {{-- Complete Sale --}}
                    <button
                        type="submit"
                        class="btn btn-success btn-lg w-100"
                        id="completeSale"
                    >

                        <i class="fas fa-check-circle me-1"></i>

                        {{ __('dashboard.complete_sale') }}

                    </button>


                    <button
                        type="button"
                        class="btn btn-outline-danger w-100 mt-2"
                        id="clearCart"
                    >

                        <i class="fas fa-trash me-1"></i>

                        {{ __('dashboard.clear_sale') }}

                    </button>

                </div>

            </div>

        </form>

    </div>

    @include('components.quick-customer-modal')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ------------------------------------
            // DOM Elements
            // ------------------------------------

            const form = document.getElementById('saleForm');

            const searchInput = document.getElementById('productSearch');
            const searchButton = document.getElementById('searchButton');
            const searchResults = document.getElementById('searchResults');
            const searchMessage = document.getElementById('searchMessage');

            const cartItems = document.getElementById('cartItems');

            const invoiceDiscountInput = document.getElementById('invoiceDiscount');

            const paidUSDInput = document.getElementById('paid_usd');
            const paidLBPInput = document.getElementById('paid_lbp');

            const exchangeRateInput = document.getElementById('exchange_rate');

            const remainingUSDInput = document.getElementById('remaining_usd');
            const remainingLBPInput = document.getElementById('remaining_lbp');

            const invoiceTotalInput = document.getElementById('invoice_total_usd');

            const completeSaleButton = document.getElementById('completeSale');


            // ------------------------------------
            // State
            // ------------------------------------

            let cart = {};

            let searchTimeout = null;

            let isSearching = false;

            let isSubmitting = false;

            const searchUrl = @json(route('sale.products.search'));

            const csrfToken = @json(csrf_token());


            // ------------------------------------
            // Helpers
            // ------------------------------------

            function formatNumber(value, decimals = 2) {

                return Number(value).toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });

            }


            function getExchangeRate() {

                return Number(exchangeRateInput.value) || 0;

            }


            function getInvoiceTotal() {

                return Number(invoiceTotalInput.value) || 0;

            }


            function getPaidUSD() {

                return Number(paidUSDInput.value) || 0;

            }


            function getPaidLBP() {

                return Number(paidLBPInput.value) || 0;

            }


            // Always round UP to the next 1,000 LBP.
            function roundLBPUp(amount) {

                if (amount <= 0) {
                    return 0;
                }

                return Math.ceil(amount / 1000) * 1000;

            }


            // ------------------------------------
            // Search Products
            // ------------------------------------

            async function searchProducts(value) {

                value = value.trim();

                if (!value) {

                    searchResults.style.display = 'none';

                    searchMessage.textContent = '';

                    return;
                }

                if (isSearching) {
                    return;
                }

                isSearching = true;

                searchMessage.textContent =
                    @json(__('dashboard.searching'));

                try {

                    const response = await fetch(
                        `${searchUrl}?search=${encodeURIComponent(value)}`,
                        {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        }
                    );

                    if (!response.ok) {
                        throw new Error('Search request failed.');
                    }

                    const data = await response.json();

                    displaySearchResults(data.products, value);

                } catch (error) {

                    searchMessage.textContent =
                        @json(__('dashboard.search_products_error'));

                    searchResults.style.display = 'none';

                } finally {

                    isSearching = false;

                }

            }


            // ------------------------------------
            // Display Search Results
            // ------------------------------------

            function displaySearchResults(products, searchValue) {

                searchResults.innerHTML = '';

                if (!products.length) {

                    searchResults.style.display = 'none';

                    searchMessage.textContent =
                        @json(__('dashboard.no_available_product_found'));

                    return;
                }

                searchMessage.textContent = '';

                products.forEach(product => {

                    const button = document.createElement('button');

                    button.type = 'button';

                    button.className =
                        'list-group-item list-group-item-action d-flex justify-content-between align-items-center';

                    const info = document.createElement('div');

                    const name = document.createElement('strong');

                    name.textContent = product.name;

                    const details = document.createElement('small');

                    details.className = 'd-block text-muted';

                    details.textContent =
                        `${@json(__('dashboard.barcode'))}: ${product.barcode || '-'} | ${@json(__('dashboard.stock'))}: ${product.stock}`;

                    info.appendChild(name);

                    info.appendChild(details);

                    const price = document.createElement('strong');

                    price.textContent =
                        `${Number(product.price).toFixed(2)} USD`;

                    button.appendChild(info);

                    button.appendChild(price);

                    button.addEventListener('click', function () {

                        addProduct(product);

                    });

                    searchResults.appendChild(button);

                });

                searchResults.style.display = 'block';


                // Automatically add exact barcode matches.
                if (
                    products.length === 1 &&
                    products[0].barcode &&
                    products[0].barcode.toLowerCase() === searchValue.toLowerCase()
                ) {

                    addProduct(products[0]);

                }

            }


            // ------------------------------------
            // Add Product to Cart
            // ------------------------------------

            function addProduct(product) {

                const productId = product.id;

                if (cart[productId]) {

                    const newQuantity = cart[productId].quantity + 1;

                    if (newQuantity > product.stock) {

                        alert(
                            @json(__('dashboard.requested_quantity_exceeds_stock'))
                        );

                        return;
                    }

                    cart[productId].quantity = newQuantity;

                } else {

                    cart[productId] = {

                        id: product.id,

                        name: product.name,

                        barcode: product.barcode,

                        price: Number(product.price),

                        stock: Number(product.stock),

                        quantity: 1,

                        discount: 0

                    };

                }

                searchInput.value = '';

                searchResults.style.display = 'none';

                searchMessage.textContent = '';

                renderCart();

                // Keep focus on barcode input for the next scan.
                searchInput.focus();

            }


            // ------------------------------------
            // Render Cart
            // ------------------------------------

            function renderCart() {

                cartItems.innerHTML = '';

                const products = Object.values(cart);

                if (!products.length) {

                    cartItems.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                                <p class="mb-0">
                                    {{ __('dashboard.no_products_added') }}
                                </p>
                                <small>
                                    {{ __('dashboard.scan_or_search_product') }}
                                </small>
                            </td>
                        </tr>
                    `;

                    calculateTotals();

                    return;
                }


                products.forEach((product, index) => {

                    const row = document.createElement('tr');


                    // Product
                    const productCell = document.createElement('td');

                    const productName = document.createElement('strong');

                    productName.textContent = product.name;

                    const productBarcode = document.createElement('small');

                    productBarcode.className = 'd-block text-muted';

                    productBarcode.textContent = product.barcode || '';

                    productCell.appendChild(productName);

                    productCell.appendChild(productBarcode);


                    // Price
                    const priceCell = document.createElement('td');

                    priceCell.textContent =
                        `${product.price.toFixed(2)}`;


                    // Quantity
                    const quantityCell = document.createElement('td');

                    const quantityInput = document.createElement('input');

                    quantityInput.type = 'number';

                    quantityInput.min = 1;

                    quantityInput.max = product.stock;

                    quantityInput.value = product.quantity;

                    quantityInput.className = 'form-control form-control-sm';

                    quantityInput.addEventListener('change', function () {

                        let quantity = parseInt(this.value) || 1;

                        if (quantity < 1) {
                            quantity = 1;
                        }

                        if (quantity > product.stock) {

                            alert(
                                @json(__('dashboard.requested_quantity_exceeds_stock'))
                            );

                            quantity = product.stock;

                        }

                        cart[product.id].quantity = quantity;

                        renderCart();

                    });

                    quantityCell.appendChild(quantityInput);


                    // Item Discount
                    const discountCell = document.createElement('td');

                    const discountInput = document.createElement('input');

                    discountInput.type = 'number';

                    discountInput.min = 0;

                    discountInput.step = '0.01';

                    discountInput.value = product.discount;

                    discountInput.className = 'form-control form-control-sm';

                    discountInput.addEventListener('change', function () {

                        let discount = Number(this.value) || 0;

                        const maxDiscount =
                            product.price * product.quantity;

                        if (discount < 0) {
                            discount = 0;
                        }

                        if (discount > maxDiscount) {

                            alert(
                                @json(__('dashboard.discount_exceeds_product_total'))
                            );

                            discount = maxDiscount;

                        }

                        cart[product.id].discount = discount;

                        renderCart();

                    });

                    discountCell.appendChild(discountInput);


                    // Line Total
                    const totalCell = document.createElement('td');

                    const lineTotal = Math.max(
                        0,
                        (product.price * product.quantity) - product.discount
                    );

                    totalCell.textContent = lineTotal.toFixed(2);


                    // Remove Button
                    const actionCell = document.createElement('td');

                    const removeButton = document.createElement('button');

                    removeButton.type = 'button';

                    removeButton.className =
                        'btn btn-sm btn-outline-danger';

                    removeButton.innerHTML =
                        '<i class="fas fa-trash"></i>';

                    removeButton.addEventListener('click', function () {

                        delete cart[product.id];

                        renderCart();

                        searchInput.focus();

                    });

                    actionCell.appendChild(removeButton);


                    // Hidden Inputs
                    const hiddenProduct = document.createElement('input');

                    hiddenProduct.type = 'hidden';

                    hiddenProduct.name =
                        `items[${index}][product_id]`;

                    hiddenProduct.value = product.id;


                    const hiddenQuantity = document.createElement('input');

                    hiddenQuantity.type = 'hidden';

                    hiddenQuantity.name =
                        `items[${index}][quantity]`;

                    hiddenQuantity.value = product.quantity;


                    const hiddenDiscount = document.createElement('input');

                    hiddenDiscount.type = 'hidden';

                    hiddenDiscount.name =
                        `items[${index}][discount]`;

                    hiddenDiscount.value = product.discount;


                    actionCell.appendChild(hiddenProduct);

                    actionCell.appendChild(hiddenQuantity);

                    actionCell.appendChild(hiddenDiscount);


                    row.appendChild(productCell);

                    row.appendChild(priceCell);

                    row.appendChild(quantityCell);

                    row.appendChild(discountCell);

                    row.appendChild(totalCell);

                    row.appendChild(actionCell);

                    cartItems.appendChild(row);

                });

                calculateTotals();

            }


            // ------------------------------------
            // Calculate Invoice Totals
            // ------------------------------------

            function calculateTotals() {

                const products = Object.values(cart);

                let subtotal = 0;

                let totalQuantity = 0;

                products.forEach(product => {

                    const itemTotal =
                        (product.price * product.quantity) - product.discount;

                    subtotal += itemTotal;

                    totalQuantity += product.quantity;

                });


                const invoiceDiscount = Math.max(
                    0,
                    Number(invoiceDiscountInput.value) || 0
                );

                const total = Math.max(
                    0,
                    subtotal - invoiceDiscount
                );


                // Store total for payment calculations.
                invoiceTotalInput.value = total.toFixed(2);


                document.getElementById('subtotal').textContent =
                    `${subtotal.toFixed(2)} USD`;

                document.getElementById('total').textContent =
                    `${total.toFixed(2)} USD`;

                document.getElementById('itemsCount').textContent =
                    `${totalQuantity} ${@json(__('dashboard.items'))}`;

                document.getElementById('summaryItems').textContent =
                    totalQuantity;


                updatePaymentSummary();

            }


            // ------------------------------------
            // Update Payment Summary
            // ------------------------------------

            function updatePaymentSummary() {

                const total = getInvoiceTotal();

                const rate = getExchangeRate();

                const paidUSD = getPaidUSD();

                const paidLBP = getPaidLBP();


                if (rate <= 0) {

                    remainingUSDInput.value = 'Invalid exchange rate';

                    remainingLBPInput.value = '0';

                    return;
                }


                // Convert LBP payment to USD for display.
                const paidLBPInUSD = paidLBP / rate;


                // Remaining balance after entered payments.
                const remainingUSD = Math.max(
                    0,
                    total - paidUSD - paidLBPInUSD
                );


                // Display the remaining balance in USD.
                remainingUSDInput.value =
                    formatNumber(remainingUSD, 8);


                // Display the amount required to settle
                // the remaining balance in LBP, rounded UP.
                const remainingLBP = roundLBPUp(
                    remainingUSD * rate
                );

                remainingLBPInput.value =
                    formatNumber(remainingLBP, 0);

            }


            // ------------------------------------
            // Search Input Events
            // ------------------------------------

            searchInput.addEventListener('input', function () {

                clearTimeout(searchTimeout);

                const value = this.value.trim();

                if (!value) {

                    searchResults.style.display = 'none';

                    searchMessage.textContent = '';

                    return;
                }

                searchTimeout = setTimeout(function () {

                    searchProducts(value);

                }, 300);

            });


            searchButton.addEventListener('click', function () {

                clearTimeout(searchTimeout);

                searchProducts(searchInput.value);

            });


            // USB Barcode Scanner usually sends Enter after scanning.
            searchInput.addEventListener('keydown', function (event) {

                if (event.key === 'Enter') {

                    event.preventDefault();

                    clearTimeout(searchTimeout);

                    searchProducts(this.value);

                }

            });


            // ------------------------------------
            // Payment Input Events
            // ------------------------------------

            paidUSDInput.addEventListener('input', updatePaymentSummary);

            paidLBPInput.addEventListener('input', updatePaymentSummary);

            invoiceDiscountInput.addEventListener('input', calculateTotals);


            // ------------------------------------
            // Clear Cart
            // ------------------------------------

            document.getElementById('clearCart')
                .addEventListener('click', function () {

                    if (!Object.keys(cart).length) {
                        return;
                    }

                    if (!confirm(
                        @json(__('dashboard.clear_sale_confirmation'))
                    )) {
                        return;
                    }

                    cart = {};

                    invoiceDiscountInput.value = 0;

                    paidUSDInput.value = 0;

                    paidLBPInput.value = 0;

                    renderCart();

                    searchInput.value = '';

                    searchInput.focus();

                });


            // ------------------------------------
            // Prepare Payment Inputs
            // ------------------------------------

            function appendPaymentInput(name, value) {

                const input = document.createElement('input');

                input.type = 'hidden';

                input.name = name;

                input.value = value;

                input.classList.add('generated-payment-input');

                form.appendChild(input);

            }


            function preparePayments() {

                // Remove previously generated payment inputs.
                form.querySelectorAll('.generated-payment-input')
                    .forEach(input => input.remove());


                const payments = [];

                const paidUSD = getPaidUSD();

                const paidLBP = getPaidLBP();


                // USD payment.
                if (paidUSD > 0) {

                    payments.push({
                        amount: paidUSD.toFixed(2),
                        currency: 'USD',
                        payment_method:
                            document.getElementById('payment_method_usd').value
                    });

                }


                // LBP payment.
                if (paidLBP > 0) {

                    payments.push({
                        amount: paidLBP.toFixed(0),
                        currency: 'LBP',
                        payment_method:
                            document.getElementById('payment_method_lbp').value
                    });

                }


                // Add only positive payments.
                payments.forEach((payment, index) => {

                    Object.entries(payment).forEach(([key, value]) => {

                        appendPaymentInput(
                            `payments[${index}][${key}]`,
                            value
                        );

                    });

                });

            }


            // ------------------------------------
            // Form Validation
            // ------------------------------------

            form.addEventListener('submit', function (event) {

                if (isSubmitting) {

                    event.preventDefault();

                    return;
                }


                if (!Object.keys(cart).length) {

                    event.preventDefault();

                    alert(
                        @json(__('dashboard.add_at_least_one_product'))
                    );

                    searchInput.focus();

                    return;
                }


                const subtotal = Object.values(cart).reduce(
                    (sum, product) => {

                        return sum +
                            (product.price * product.quantity) -
                            product.discount;

                    },
                    0
                );


                const invoiceDiscount =
                    Number(invoiceDiscountInput.value) || 0;

                const total = Math.max(
                    0,
                    subtotal - invoiceDiscount
                );


                const paidUSD = getPaidUSD();

                const paidLBP = getPaidLBP();

                const rate = getExchangeRate();


                if (invoiceDiscount < 0 || invoiceDiscount > subtotal) {

                    event.preventDefault();

                    alert(
                        @json(__('dashboard.invoice_discount_exceeds_subtotal'))
                    );

                    return;
                }


                if (paidUSD < 0 || paidLBP < 0) {

                    event.preventDefault();

                    alert('Payment amounts cannot be negative.');

                    return;
                }


                if (!Number.isInteger(paidLBP)) {

                    event.preventDefault();

                    alert('LBP payment must be a whole number.');

                    paidLBPInput.focus();

                    return;
                }


                if (rate <= 0) {

                    event.preventDefault();

                    alert('The exchange rate is invalid.');

                    return;
                }


                const paidTotalUSD = paidUSD + (paidLBP / rate);


                // Prevent payments that exceed the invoice,
                // except for the permitted LBP rounding excess.
                if (paidTotalUSD > total) {

                    const exactRemainingLBP =
                        Math.max(0, total - paidUSD) * rate;

                    const maximumRoundedLBP =
                        roundLBPUp(exactRemainingLBP);

                    const remainingAfterUSD =
                        Math.max(0, total - paidUSD);

                    const roundingAllowed =
                        paidLBP > exactRemainingLBP &&
                        paidLBP <= maximumRoundedLBP &&
                        paidUSD <= total &&
                        remainingAfterUSD > 0;

                    if (!roundingAllowed) {

                        event.preventDefault();

                        alert(
                            'Payment exceeds the remaining balance, even after the permitted rounding.'
                        );

                        return;
                    }

                }


                // Prepare payments array for Laravel.
                preparePayments();


                isSubmitting = true;

                completeSaleButton.disabled = true;

            });


            // ------------------------------------
            // Keyboard Shortcut
            // ------------------------------------

            document.addEventListener('keydown', function (event) {

                if (event.key === 'F2') {

                    event.preventDefault();

                    searchInput.focus();

                    searchInput.select();

                }

            });


            // ------------------------------------
            // Initial State
            // ------------------------------------

            renderCart();

            updatePaymentSummary();

            searchInput.focus();

        });
    </script>

@endsection
