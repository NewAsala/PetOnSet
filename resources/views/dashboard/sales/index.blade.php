@extends('layouts.app')

@section('content')
    @php
        $breadcrumbItems = [
            ['label' => __('dashboard.sales')],
        ];

        $statusBadge = function ($status) {
            return match ($status) {
                'Paid' => 'badge-sa-success',
                'Partially Paid' => 'badge-sa-warning',
                default => 'badge-sa-danger',
            };
        };

        $statusLabel = function ($status) {
            return match ($status) {
                'Paid' => __('dashboard.paid'),
                'Partially Paid' => __('dashboard.partially_paid'),
                'Unpaid' => __('dashboard.unpaid'),
                default => $status ?? __('dashboard.unknown'),
            };
        };

        $paymentMethodLabel = function ($paymentMethod) {
            $paymentMethod = str_replace('_', ' ', $paymentMethod);

            return match ($paymentMethod) {
                'Cash' => __('dashboard.cash'),
                'By Whish' => __('dashboard.by_whish'),
                'Mixed' => __('dashboard.mixed_payment_methods'),
                default => $paymentMethod,
            };
        };
    @endphp

    <div class="py-5">
        <div class="row g-4 align-items-center">
            <div class="col">
                @include('components.breadcrumb', ['items' => $breadcrumbItems])
                <h1 class="h3 m-0">{{ __('dashboard.sales') }}</h1>
            </div>
            <div class="col-auto">
                <a href="{{ route('sale.create') }}" class="btn btn-primary">{{ __('dashboard.new_sale') }}</a>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">{{ __('dashboard.pending_payment_sales') }}</h2>
        </div>
        <div class="p-4">
            <input type="text" placeholder="{{ __('dashboard.search_sales') }}" class="form-control form-control--search mx-auto"
                id="pending-sales-search" aria-label="{{ __('dashboard.search_sales_label') }}" />
        </div>
        <div class="sa-divider"></div>
        <div class="table-responsive">
            <table class="sa-datatables-init text-nowrap" data-order="[[ 1, &quot;desc&quot; ]]"
                data-sa-search-input="#pending-sales-search">
                <thead>
                    <tr>
                        <th>{{ __('dashboard.invoice') }}</th>
                        <th>{{ __('dashboard.date') }}</th>
                        <th>{{ __('dashboard.customer') }}</th>
                        <th>{{ __('dashboard.payment_method') }}</th>
                        <th>{{ __('dashboard.payment_status') }}</th>
                        <th>{{ __('dashboard.items') }}</th>
                        <th>{{ __('dashboard.total') }}</th>
                        <th>{{ __('dashboard.paid') }}</th>
                        <th>{{ __('dashboard.remaining') }}</th>
                        <th>{{ __('dashboard.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingPaymentSales as $sale)
                        <tr>
                            <td>
                                <a href="{{ route('sale.show', $sale) }}" class="text-reset fw-semibold">#{{ $sale->invoice_number }}</a>
                            </td>
                            <td>{{ $sale->created_at->format('M j, Y') }}<div class="text-muted small">{{ $sale->created_at->format('g:i A') }}</div></td>
                            <td>{{ $sale->customer?->name ?? __('dashboard.walk_in_customer') }}</td>
                            <td>{{ $paymentMethodLabel($sale->payment_method) }}</td>
                            <td><span class="badge {{ $statusBadge($sale->status) }}">{{ $statusLabel($sale->status) }}</span></td>
                            <td>{{ $sale->sale_items_count }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->total, 2) }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->paid, 2) }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->remaining_amount, 2) }}</td>
                            <td>
                                <a href="{{ route('sale.show', $sale) }}" class="btn btn-sm btn-outline-dark">
                                    {{ __('dashboard.record_details') }}
                                </a>
                                @if (
                                    in_array($sale->status, ['Unpaid', 'Partially Paid'], true) &&
                                    bccomp((string) $sale->paid, (string) $sale->total, 8) < 0 &&
                                    $sale->sale_items_with_returns_count === 0
                                )
                                    <a href="{{ route('sale.edit', $sale) }}" class="btn btn-sm btn-outline-primary">
                                        {{ __('dashboard.edit') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">{{ __('dashboard.completed_payment_sales') }}</h2>
        </div>
        <div class="p-4">
            <input type="text" placeholder="{{ __('dashboard.search_sales') }}" class="form-control form-control--search mx-auto"
                id="completed-sales-search" aria-label="{{ __('dashboard.search_sales_label') }}" />
        </div>
        <div class="sa-divider"></div>
        <div class="table-responsive">
            <table class="sa-datatables-init text-nowrap" data-order="[[ 1, &quot;desc&quot; ]]"
                data-sa-search-input="#completed-sales-search">
                <thead>
                    <tr>
                        <th>{{ __('dashboard.invoice') }}</th>
                        <th>{{ __('dashboard.date') }}</th>
                        <th>{{ __('dashboard.customer') }}</th>
                        <th>{{ __('dashboard.payment_method') }}</th>
                        <th>{{ __('dashboard.payment_status') }}</th>
                        <th>{{ __('dashboard.items') }}</th>
                        <th>{{ __('dashboard.total') }}</th>
                        <th>{{ __('dashboard.paid') }}</th>
                        <th>{{ __('dashboard.remaining') }}</th>
                        <th>{{ __('dashboard.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($completedPaymentSales as $sale)
                        <tr>
                            <td>
                                <a href="{{ route('sale.show', $sale) }}" class="text-reset fw-semibold">#{{ $sale->invoice_number }}</a>
                            </td>
                            <td>{{ $sale->created_at->format('M j, Y') }}<div class="text-muted small">{{ $sale->created_at->format('g:i A') }}</div></td>
                            <td>{{ $sale->customer?->name ?? __('dashboard.walk_in_customer') }}</td>
                            <td>{{ $paymentMethodLabel($sale->payment_method) }}</td>
                            <td><span class="badge {{ $statusBadge($sale->status) }}">{{ $statusLabel($sale->status) }}</span></td>
                            <td>{{ $sale->sale_items_count }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->total, 2) }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->paid, 2) }}</td>
                            <td><span class="sa-price__symbol">$</span>{{ number_format((float) $sale->remaining_amount, 2) }}</td>
                            <td>
                                <a href="{{ route('sale.show', $sale) }}" class="btn btn-sm btn-outline-dark">
                                    {{ __('dashboard.record_details') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
