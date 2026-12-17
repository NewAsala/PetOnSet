@extends('layouts.app')

@section('content')
    @php
        $breadcrumbItems = [
            ['label' => __('dashboard.sales'), 'url' => route('sale.index')],
            ['label' => __('dashboard.edit_sale')],
        ];
    @endphp

    <div class="py-5">
        @include('components.breadcrumb', ['items' => $breadcrumbItems])
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h3 mb-1">{{ __('dashboard.edit_sale') }}</h1>
                <p class="text-muted mb-0">
                    {{ __('dashboard.invoice_number') }} #{{ $sale->invoice_number }}
                </p>
            </div>

        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('sale.update', $sale) }}" method="POST" id="saleEditForm">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-body">
                <label for="customer_id" class="form-label">{{ __('dashboard.customer') }}</label>
                <div class="d-flex gap-2">
                    <select name="customer_id" id="customer_id" class="form-select">
                        <option value="">{{ __('dashboard.walk_in_customer') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}"
                                @selected(old('customer_id', $sale->customer_id) == $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-outline-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
                        {{ __('dashboard.add') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <label class="form-label fw-semibold" for="productSearch">
                    {{ __('dashboard.scan_barcode_search_product') }}
                </label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                    <input type="text" id="productSearch" class="form-control"
                        placeholder="{{ __('dashboard.scan_barcode_placeholder') }}" autocomplete="off">
                    <button type="button" class="btn btn-primary" id="searchButton">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <div class="form-text">{{ __('dashboard.scanner_help') }}</div>
                <div id="searchMessage" class="small mt-2"></div>
                <div id="searchResults" class="list-group mt-2" style="display:none;"></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0">{{ __('dashboard.products') }}</h2>
                <button type="button" class="btn btn-outline-primary btn-sm" id="addSaleItem">
                    {{ __('dashboard.add_product') }}
                </button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.product') }}</th>
                            <th>{{ __('dashboard.quantity') }}</th>
                            <th>{{ __('dashboard.price') }} (USD)</th>
                            <th>{{ __('dashboard.discount') }} (USD)</th>
                            <th class="text-end">{{ __('dashboard.total') }} (USD)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="saleItems">
                        @foreach (old('items', $items) as $index => $item)
                            <tr class="sale-item-row">
                                <td>
                                    <select name="items[{{ $index }}][product_id]"
                                        class="form-select sale-product" required>
                                        <option value="">{{ __('dashboard.select_product') }}</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}"
                                                data-price="{{ number_format((float) $product->selling_price, 2, '.', '') }}"
                                                @selected(($item['product_id'] ?? '') == $product->id)>
                                                {{ $product->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="items[{{ $index }}][quantity]"
                                        class="form-control sale-quantity" min="1" step="1"
                                        value="{{ $item['quantity'] ?? 1 }}" required>
                                </td>
                                <td>
                                    <input type="number" name="items[{{ $index }}][price]"
                                        class="form-control sale-price" min="0" step="0.01"
                                        value="{{ $item['price'] ?? '' }}" readonly required>
                                </td>
                                <td>
                                    <input type="number" name="items[{{ $index }}][discount]"
                                        class="form-control sale-item-discount" min="0" step="0.01"
                                        value="{{ $item['discount'] ?? 0 }}">
                                </td>
                                <td class="text-end sale-line-total">0.00</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm removeSaleItem"
                                        aria-label="{{ __('dashboard.remove_product') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <template id="saleItemTemplate">
            <tr class="sale-item-row">
                <td>
                    <select name="items[__INDEX__][product_id]" class="form-select sale-product" required>
                        <option value="">{{ __('dashboard.select_product') }}</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}"
                                data-price="{{ number_format((float) $product->selling_price, 2, '.', '') }}">
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" name="items[__INDEX__][quantity]"
                        class="form-control sale-quantity" min="1" step="1" value="1" required>
                </td>
                <td>
                    <input type="number" name="items[__INDEX__][price]"
                        class="form-control sale-price" min="0" step="0.01" value="0.00" readonly required>
                </td>
                <td>
                    <input type="number" name="items[__INDEX__][discount]"
                        class="form-control sale-item-discount" min="0" step="0.01" value="0">
                </td>
                <td class="text-end sale-line-total">0.00</td>
                <td class="text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm removeSaleItem"
                        aria-label="{{ __('dashboard.remove_product') }}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        </template>

        <div class="row justify-content-end">
            <div class="col-xl-5 col-lg-6">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-0"><strong>{{ __('dashboard.payment_summary') }}</strong></h2>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info py-2">
                            {{ __('dashboard.sale_edit_payment_note') }}
                        </div>

                        <div class="mb-3">
                            <label for="exchange_rate" class="form-label">
                                {{ __('dashboard.exchange_rate') }} (1 USD = LBP)
                            </label>
                            <input type="text" id="exchange_rate" class="form-control"
                                value="{{ $exchangeRate }}" readonly>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <strong>{{ __('dashboard.subtotal') }}</strong>
                            <strong id="saleSubtotal">0.00 USD</strong>
                        </div>

                        <div class="mb-3">
                            <label for="discount" class="form-label">
                                {{ __('dashboard.invoice_discount') }} (USD)
                            </label>
                            <input type="number" name="discount" id="discount" class="form-control"
                                min="0" step="0.01" value="{{ old('discount', $sale->discount ?? 0) }}">
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <strong>{{ __('dashboard.total') }}</strong>
                            <strong id="saleTotal">0.00 USD</strong>
                        </div>

                        <hr>

                        <h3 class="h6 mb-3"><strong>{{ __('dashboard.new_payment') }}</strong> (USD)</h3>
                        <div class="mb-3">
                            <label for="new_payment_usd" class="form-label">
                                {{ __('dashboard.paid_amount') }} (USD)
                            </label>
                            <input type="number" name="new_payment_usd" id="new_payment_usd"
                                class="form-control" min="0" step="0.01"
                                value="{{ old('new_payment_usd', 0) }}" placeholder="0.00">
                            <label for="new_payment_method_usd" class="form-label mt-2">
                                {{ __('dashboard.payment_method_label') }}
                            </label>
                            <select name="new_payment_method_usd" id="new_payment_method_usd" class="form-select">
                                @foreach (\App\Enums\PaymentMethodEnum::cases() as $method)
                                    <option value="{{ $method->value }}"
                                        @selected(old('new_payment_method_usd', \App\Enums\PaymentMethodEnum::CASH->value) === $method->value)>
                                        {{ __('dashboard.' . strtolower($method->value)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <h3 class="h6 mb-3"><strong>{{ __('dashboard.new_payment') }} (LBP)</strong></h3>
                        <div class="mb-3">
                            <label for="new_payment_lbp" class="form-label">
                                {{ __('dashboard.paid_amount') }} (LBP)
                            </label>
                            <input type="number" name="new_payment_lbp" id="new_payment_lbp"
                                class="form-control" min="0" step="1"
                                value="{{ old('new_payment_lbp', 0) }}" placeholder="0">
                            <small class="form-text text-muted">
                                {{ __('dashboard.lbp_payment_whole_number') }}
                            </small>
                            <label for="new_payment_method_lbp" class="form-label mt-2">
                                {{ __('dashboard.payment_method_label') }}
                            </label>
                            <select name="new_payment_method_lbp" id="new_payment_method_lbp" class="form-select">
                                @foreach (\App\Enums\PaymentMethodEnum::cases() as $method)
                                    <option value="{{ $method->value }}"
                                        @selected(old('new_payment_method_lbp', \App\Enums\PaymentMethodEnum::CASH->value) === $method->value)>
                                        {{ __('dashboard.' . strtolower($method->value)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-3">
                            <strong>{{ __('dashboard.paid') }}</strong>
                            <strong id="salePaid">{{ number_format((float) $sale->paid, 2) }} USD</strong>
                        </div>

                        <div class="mb-3">
                            <label for="saleRemainingUSD" class="form-label">
                                {{ __('dashboard.remaining_amount') }} (USD)
                            </label>
                            <input type="text" id="saleRemainingUSD"
                                class="form-control fw-semibold" value="0.00" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="saleRemainingLBP" class="form-label">
                                {{ __('dashboard.remaining_in_lbp') }}
                            </label>
                            <input type="text" id="saleRemainingLBP"
                                class="form-control fw-semibold" value="0" readonly>
                            <small class="form-text text-muted">
                                {{ __('dashboard.rounded_up_to_nearest_1000') }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-5">
            <a href="{{ route('sale.show', $sale) }}" class="btn btn-light border">
                {{ __('dashboard.cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                {{ __('dashboard.save_changes') }}
            </button>
        </div>
    </form>

    @include('components.quick-customer-modal')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('productSearch');
            const searchButton = document.getElementById('searchButton');
            const searchResults = document.getElementById('searchResults');
            const searchMessage = document.getElementById('searchMessage');
            const searchUrl = @json(route('sale.products.search'));
            let searchTimeout;

            function addSearchedProduct(product) {
                const existingRow = Array.from(itemsBody.querySelectorAll('.sale-item-row'))
                    .find(row => row.querySelector('.sale-product').value === String(product.id));

                if (existingRow) {
                    const quantityInput = existingRow.querySelector('.sale-quantity');
                    quantityInput.value = (Number(quantityInput.value) || 0) + 1;
                    existingRow.querySelector('.sale-price').value =
                        Number(product.price).toFixed(2);
                    searchInput.value = '';
                    searchResults.style.display = 'none';
                    searchMessage.textContent = '';
                    calculateTotals();
                    return;
                }

                let row = itemsBody.querySelector('.sale-item-row:last-child');
                if (!row || row.querySelector('.sale-product').value) {
                    document.getElementById('addSaleItem').click();
                    row = itemsBody.lastElementChild;
                }

                const productSelect = row.querySelector('.sale-product');
                productSelect.value = String(product.id);
                productSelect.dispatchEvent(new Event('change'));
                row.querySelector('.sale-price').value = Number(product.price).toFixed(2);
                searchInput.value = '';
                searchResults.style.display = 'none';
                searchMessage.textContent = '';
                calculateTotals();
            }

            async function searchProducts(value) {
                value = value.trim();
                if (!value) {
                    searchResults.style.display = 'none';
                    searchMessage.textContent = '';
                    return;
                }

                searchMessage.textContent = @json(__('dashboard.searching'));
                try {
                    const response = await fetch(
                        `${searchUrl}?search=${encodeURIComponent(value)}`,
                        { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) } }
                    );
                    if (!response.ok) throw new Error('Search request failed.');

                    const data = await response.json();
                    searchResults.innerHTML = '';
                    if (!data.products.length) {
                        searchResults.style.display = 'none';
                        searchMessage.textContent = @json(__('dashboard.no_available_product_found'));
                        return;
                    }

                    searchMessage.textContent = '';
                    data.products.forEach(product => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                        button.innerHTML = `<div><strong>${product.name}</strong><small class="d-block text-muted">${@json(__('dashboard.barcode'))}: ${product.barcode || '-'} | ${@json(__('dashboard.stock'))}: ${product.stock}</small></div><strong>${Number(product.price).toFixed(2)} USD</strong>`;
                        button.addEventListener('click', () => addSearchedProduct(product));
                        searchResults.appendChild(button);
                    });
                    searchResults.style.display = 'block';

                    if (data.products.length === 1 &&
                        data.products[0].barcode &&
                        data.products[0].barcode.toLowerCase() === value.toLowerCase()) {
                        addSearchedProduct(data.products[0]);
                    }
                } catch (error) {
                    searchMessage.textContent = @json(__('dashboard.search_products_error'));
                    searchResults.style.display = 'none';
                }
            }

            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => searchProducts(this.value), 300);
            });
            searchButton.addEventListener('click', () => searchProducts(searchInput.value));
            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    searchProducts(this.value);
                }
            });

            const form = document.getElementById('saleEditForm');
            const itemsBody = document.getElementById('saleItems');
            const itemTemplate = document.getElementById('saleItemTemplate');
            const discountInput = document.getElementById('discount');
            const paidAmount = Number(@json($sale->paid ?? 0));
            const exchangeRate = Number(@json($exchangeRate));
            const newPaymentUSDInput = document.getElementById('new_payment_usd');
            const newPaymentLBPInput = document.getElementById('new_payment_lbp');
            let nextIndex = Math.max(
                -1,
                ...Array.from(itemsBody.querySelectorAll('[name]'))
                    .map(input => {
                        const match = input.name.match(/^items\[(\d+)\]/);
                        return match ? Number(match[1]) : -1;
                    })
            ) + 1;

            function calculateTotals() {
                let subtotal = 0;

                itemsBody.querySelectorAll('.sale-item-row').forEach(row => {
                    const quantity = Math.max(0, Number(row.querySelector('.sale-quantity').value) || 0);
                    const price = Math.max(0, Number(row.querySelector('.sale-price').value) || 0);
                    const itemDiscount = Math.max(0, Number(row.querySelector('.sale-item-discount').value) || 0);
                    const lineTotal = Math.max(0, quantity * price - itemDiscount);

                    row.querySelector('.sale-line-total').textContent = lineTotal.toFixed(2);
                    subtotal += lineTotal;
                });

                const discount = Math.max(0, Number(discountInput.value) || 0);
                const total = Math.max(0, subtotal - discount);
                const newPaidUSD = Math.max(0, Number(newPaymentUSDInput.value) || 0);
                const newPaidLBP = Math.max(0, Number(newPaymentLBPInput.value) || 0);
                const totalPaid = paidAmount + newPaidUSD
                    + (exchangeRate > 0 ? newPaidLBP / exchangeRate : 0);
                const remainingUSD = Math.max(0, total - totalPaid);
                const remainingLBP = exchangeRate > 0
                    ? roundLBPUp(remainingUSD * exchangeRate)
                    : 0;

                document.getElementById('saleSubtotal').textContent = `${subtotal.toFixed(2)} USD`;
                document.getElementById('saleTotal').textContent = `${total.toFixed(2)} USD`;
                document.getElementById('salePaid').textContent = `${totalPaid.toFixed(2)} USD`;
                document.getElementById('saleRemainingUSD').value =
                    formatNumber(remainingUSD, 8);
                document.getElementById('saleRemainingLBP').value =
                    formatNumber(remainingLBP, 0);
            }

            function formatNumber(value, decimals = 2) {
                return Number(value).toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                });
            }

            function roundLBPUp(amount) {
                return amount <= 0 ? 0 : Math.ceil(amount / 1000) * 1000;
            }

            function initializeRow(row) {
                row.querySelector('.sale-product').addEventListener('change', function () {
                    const selectedOption = this.selectedOptions[0];
                    row.querySelector('.sale-price').value = selectedOption && selectedOption.value
                        ? selectedOption.dataset.price
                        : '0.00';
                    calculateTotals();
                });

                row.querySelectorAll('.sale-quantity, .sale-item-discount')
                    .forEach(input => input.addEventListener('input', calculateTotals));

                row.querySelector('.removeSaleItem').addEventListener('click', function () {
                    if (itemsBody.querySelectorAll('.sale-item-row').length > 1) {
                        row.remove();
                        calculateTotals();
                    }
                });

                const productSelect = row.querySelector('.sale-product');
                const selectedOption = productSelect.selectedOptions[0];
                row.querySelector('.sale-price').value = selectedOption && selectedOption.value
                    ? selectedOption.dataset.price
                    : '0.00';
            }

            itemsBody.querySelectorAll('.sale-item-row').forEach(initializeRow);

            document.getElementById('addSaleItem').addEventListener('click', function () {
                const html = itemTemplate.innerHTML.replaceAll('__INDEX__', nextIndex++);
                itemsBody.insertAdjacentHTML('beforeend', html);
                initializeRow(itemsBody.lastElementChild);
                calculateTotals();
            });

            discountInput.addEventListener('input', calculateTotals);
            newPaymentUSDInput.addEventListener('input', calculateTotals);
            newPaymentLBPInput.addEventListener('input', calculateTotals);

            function appendPaymentInput(name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                input.classList.add('generated-payment-input');
                form.appendChild(input);
            }

            form.addEventListener('submit', function (event) {
                const amountUSD = Number(newPaymentUSDInput.value) || 0;
                const amountLBP = Number(newPaymentLBPInput.value) || 0;

                if (!Number.isInteger(amountLBP)) {
                    event.preventDefault();
                    alert(@json(__('dashboard.lbp_payment_whole_number')));
                    newPaymentLBPInput.focus();
                    return;
                }

                form.querySelectorAll('.generated-payment-input')
                    .forEach(input => input.remove());

                const payments = [];
                if (amountUSD > 0) {
                    payments.push({
                        amount: amountUSD.toFixed(2),
                        currency: 'USD',
                        payment_method: document.getElementById('new_payment_method_usd').value,
                    });
                }
                if (amountLBP > 0) {
                    payments.push({
                        amount: amountLBP.toFixed(0),
                        currency: 'LBP',
                        payment_method: document.getElementById('new_payment_method_lbp').value,
                    });
                }

                payments.forEach((payment, index) => {
                    Object.entries(payment).forEach(([key, value]) => {
                        appendPaymentInput(`payments[${index}][${key}]`, value);
                    });
                });
            });

            calculateTotals();
        });
    </script>
@endsection
