@extends('layouts.app')

@section('content')

    @php
        $breadcrumbItems = [
            ['label' => __('dashboard.inventory_alerts')],
        ];
    @endphp

    <div class="py-5">
        <div class="row g-4 align-items-center">
            <div class="col">
                @include('components.breadcrumb', ['items' => $breadcrumbItems])
                <h1 class="h3 m-0">{{ __('dashboard.inventory_alerts') }}</h1>
                <p class="text-muted mt-2 mb-0">{{ __('dashboard.inventory_alerts_description') }}</p>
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

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ request('tab') !== 'low-stock' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#expiring-batches" type="button">
                {{ __('dashboard.expiring_batches') }}
                <span class="badge bg-danger ms-1">{{ $expiringBatches->count() }}</span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ request('tab') === 'low-stock' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#low-stock" type="button">
                {{ __('dashboard.low_stock') }}
                <span class="badge bg-warning text-dark ms-1">{{ $lowStockProducts->count() }}</span>
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade {{ request('tab') !== 'low-stock' ? 'show active' : '' }}" id="expiring-batches">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.product') }}</th>
                                <th>{{ __('dashboard.batch_number') }}</th>
                                <th>{{ __('dashboard.expiry_date') }}</th>
                                <th>{{ __('dashboard.quantity') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expiringBatches as $batch)
                                @php
                                    $days = now()->startOfDay()->diffInDays($batch->expiry_date->startOfDay(), false);
                                    $rowClass = $days < 0 ? 'table-danger' : ($days <= 7 ? 'table-warning' : 'table-warning');
                                @endphp
                                <tr id="batch-{{ $batch->id }}" class="{{ $rowClass }} {{ $focusBatchId === $batch->id ? 'border border-3 border-primary' : '' }}">
                                    <td>{{ $batch->product?->name }}</td>
                                    <td>{{ $batch->batch_number }}</td>
                                    <td>{{ $batch->expiry_date->format('Y-m-d') }}</td>
                                    <td>{{ $batch->quantity }}</td>
                                    <td>
                                        @if ($batch->expiry_date->isPast())
                                            <form method="POST" action="{{ route('inventory-alerts.write-off', $batch) }}" onsubmit='return confirm(@json(__('dashboard.write_off_expired_batch_confirm')))'>
                                                @csrf
                                                <button class="btn btn-sm btn-danger" type="submit">{{ __('dashboard.write_off_dispose') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center">{{ __('dashboard.no_expiring_batches') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ request('tab') === 'low-stock' ? 'show active' : '' }}" id="low-stock">
            <form id="purchase-order-form" method="POST" action="{{ route('inventory-alerts.purchase-order.export') }}">
                @csrf
                <input type="hidden" name="supplier_id" id="purchase-order-supplier">
                <div class="d-flex justify-content-end mb-2">
                    <button class="btn btn-primary" type="submit">{{ __('dashboard.export_purchase_order_excel') }}</button>
                </div>
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>{{ __('dashboard.product') }}</th>
                                    <th>{{ __('dashboard.supplier') }}</th>
                                    <th>{{ __('dashboard.remaining') }}</th>
                                    <th>{{ __('dashboard.minimum') }}</th>
                                    <th>{{ __('dashboard.daily_sales') }}</th>
                                    <th>{{ __('dashboard.weekly_sales') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lowStockProducts as $product)
                                    <tr id="product-{{ $product->id }}" class="{{ $focusProductId === $product->id ? 'border border-3 border-primary' : '' }}">
                                        <td>
                                            <input
                                                class="purchase-product"
                                                type="checkbox"
                                                name="product_ids[]"
                                                value="{{ $product->id }}"
                                                data-supplier-id="{{ $product->supplier?->id }}"
                                            >
                                        </td>
                                        <td>{{ $product->name }}</td>
                                        <td>{{ $product->supplier?->name ?? __('dashboard.unknown') }}</td>
                                        <td>{{ $product->stock_quantity }}</td>
                                        <td>{{ $product->min_stock }}</td>
                                        <td>{{ $product->daily_sales_rate }}</td>
                                        <td>{{ $product->weekly_sales_rate }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">{{ __('dashboard.no_low_stock_products') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const checkboxes = [...document.querySelectorAll('.purchase-product')];
            const supplierInput = document.getElementById('purchase-order-supplier');

            checkboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    const selected = checkboxes.filter(function (item) { return item.checked; });
                    const supplierId = selected.length ? selected[0].dataset.supplierId : '';

                    checkboxes.forEach(function (item) {
                        item.disabled = selected.length > 0 && item.dataset.supplierId !== supplierId && !item.checked;
                    });

                    supplierInput.value = supplierId || '';
                });
            });
        });
    </script>
@endsection
