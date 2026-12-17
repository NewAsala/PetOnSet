
@extends('layouts.app')

@section('content')

@php
    $breadcrumbItems = [
        ['label' => __('dashboard.sales'), 'url' => route('sale.index')],
        ['label' => __('dashboard.invoice_number') . ' #' . $sale->invoice_number],
    ];
@endphp

<div class="py-5">
    @include('components.breadcrumb', ['items' => $breadcrumbItems])
</div>

<div class="container-fluid py-5">

    {{-- Actions --}}
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">

        <div>
            <h4 class="mb-1">{{ __('dashboard.sales_invoice') }}</h4>

            <p class="text-muted mb-0">
                {{ __('dashboard.invoice_number') }} #{{ $sale->invoice_number }}
            </p>
        </div>

        <div class="d-flex gap-2">

            <a href="{{ route('sale.create') }}" class="btn btn-success">
                <i class="fas fa-plus me-1"></i>
                {{ __('dashboard.new_sale') }}
            </a>

            <button type="button"
                    onclick="window.print()"
                    class="btn btn-primary">
                <i class="fas fa-print me-1"></i>
                {{ __('dashboard.print_invoice') }}
            </button>

            <a href="{{ route('sale.index') }}" class="btn btn-secondary">
                {{ __('dashboard.back_to_sales') }}
            </a>

        </div>

    </div>

    {{-- @if(session('success'))
        <div class="alert alert-success no-print">
            {{ session('success') }}
        </div>
    @endif --}}

    <div class="card mb-4 no-print">
        <div class="card-header bg-white">
            <h5 class="mb-0">{{ __('dashboard.record_details') }}</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.invoice') }}</div>
                    <strong>#{{ $sale->invoice_number }}</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.date') }}</div>
                    <strong>{{ $sale->created_at->format('d/m/Y g:i A') }}</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.customer') }}</div>
                    <strong>{{ $sale->customer?->name ?? __('dashboard.walk_in_customer') }}</strong>
                    @if($sale->customer)
                    <div>
                        <strong class="small"> <span class="badge badge-sa-warning">{{ $sale->customer->phone }}</span></strong>
                        ,<strong class="small"> <span class="badge badge-sa-info">{{ $sale->customer->email }}</span></strong>
                    </div>
                    @endif
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.cashier_label') }}</div>
                    <strong>{{ $sale->user?->name ?? '-' }}</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.subtotal') }}</div>
                    <strong>{{ number_format((float) $sale->subtotal, 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.discount_items') }}</div>
                    <strong>{{ number_format((float) $sale->saleItems->sum('discount'), 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.invoice_discount') }}</div>
                    <strong>{{ number_format((float) $sale->discount, 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.discount_total') }}</div>
                    <strong>{{ number_format((float) $sale->saleItems->sum('discount') + (float) $sale->discount, 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.total') }}</div>
                    <strong>{{ number_format((float) $sale->total, 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.paid') }}</div>
                    <strong>{{ number_format((float) $sale->paid, 2) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.remaining') }}</div>
                    <strong>{{ number_format((float) $sale->remaining_amount, 8) }} USD</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.payment_status') }}</div>
                    <strong>{{ $saleStatusLabel }}</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.payment_method') }}</div>
                    <strong>{{ $paymentMethodLabel($sale->payment_method) }}</strong>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('dashboard.exchange_rate') }}</div>
                    <strong>{{ number_format((float) $exchangeRate, 0) }}</strong>
                </div>
            </div>

            <hr>
            <h6>{{ __('dashboard.products') }} {{ __('dashboard.discount') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.product') }}</th>
                            <th>{{ __('dashboard.quantity') }}</th>
                            <th>{{ __('dashboard.price') }} (USD)</th>
                            <th>{{ __('dashboard.discount') }} (USD)</th>
                            <th>{{ __('dashboard.total') }} (USD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->saleItems as $item)
                            <tr>
                                <td>{{ $item->product?->name ?? __('dashboard.deleted_product') }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ number_format((float) $item->price, 2) }}</td>
                                <td>{{ number_format((float) $item->discount, 2) }}</td>
                                <td>{{ number_format((float) $item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <hr>
            <h6>{{ __('dashboard.payment_history') }}</h6>
            @if($payments->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('dashboard.amount') }}</th>
                                <th>{{ __('dashboard.currency') }}</th>
                                <th>{{ __('dashboard.payment_method') }}</th>
                                <th>{{ __('dashboard.amount_in_usd') }}</th>
                                <th>{{ __('dashboard.date') }}</th>
                                <th>{{ __('dashboard.recorded_by') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $payment)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td>{{ $payment->currency }}</td>
                                    <td>{{ $paymentMethodLabel($payment->payment_method) }}</td>
                                    <td>{{ number_format((float) $payment->amount_usd, 8) }}</td>
                                    <td>{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y g:i A') : '-' }}</td>
                                    <td>{{ $payment->creator?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">{{ __('dashboard.no_payments_recorded') }}</p>
            @endif

            <hr>
            <h6>{{ __('dashboard.rounding_adjustments') }}</h6>
            @if($adjustments->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('dashboard.type') }}</th>
                                <th>{{ __('dashboard.amount') }}</th>
                                <th>{{ __('dashboard.currency') }}</th>
                                <th>{{ __('dashboard.amount_in_usd') }}</th>
                                <th>{{ __('dashboard.date') }}</th>
                                <th>{{ __('dashboard.recorded_by') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($adjustments as $adjustment)
                                <tr>
                                    <td>{{ $adjustment->type ?? '-' }}</td>
                                    <td>{{ number_format((float) ($adjustment->amount ?? 0), 2) }}</td>
                                    <td>{{ $adjustment->currency ?? 'USD' }}</td>
                                    <td>{{ number_format((float) ($adjustment->amount_usd ?? 0), 8) }}</td>
                                    <td>{{ $adjustment->created_at?->format('d/m/Y g:i A') ?? '-' }}</td>
                                    <td>{{ $adjustment->creator?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">{{ __('dashboard.no_rounding_adjustments') }}</p>
            @endif
        </div>
    </div>

    {{-- Printable Receipt --}}
    <div class="receipt-wrapper">

        <div class="receipt" id="receipt">

            {{-- Store Header --}}
            <div class="text-center mb-3">

                <h3 class="fw-bold mb-1">PET ON SET</h3>

                <p class="mb-1">
                    {{ __('dashboard.business_tagline') }}
                </p>

                <p class="mb-0 small">
                    {{ __('dashboard.thank_you_shopping') }}
                </p>

            </div>

            <hr>

            {{-- Invoice Details --}}
            <div class="invoice-details small">

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.invoice_label') }}</span>
                    <strong>{{ $sale->invoice_number }}</strong>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.date_label') }}</span>
                    <span>{{ $sale->created_at->format('d/m/Y') }}</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.time_label') }}</span>
                    <span>{{ $sale->created_at->format('h:i A') }}</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.customer_label') }}</span>
                    <span>
                        {{ $sale->customer?->name ?? __('dashboard.walk_in_customer') }}
                    </span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.cashier_label') }}</span>
                    <span>{{ $sale->user?->name ?? '-' }}</span>
                </div>

                {{-- <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.exchange_rate') }}</span>
                    <strong>
                        1 USD = {{ number_format((float) $exchangeRate, 0) }} LBP
                    </strong>
                </div> --}}

            </div>

            <hr>

            {{-- Products --}}
            <h6 class="fw-bold mb-2">
                {{ __('dashboard.products') }}
            </h6>

            <table class="table table-sm receipt-table">

                <thead>
                    <tr>
                        <th>{{ __('dashboard.item') }}</th>
                        <th class="text-center">{{ __('dashboard.qty') }}</th>
                        <th class="text-end">
                            {{ __('dashboard.price') }} (USD)
                        </th>
                        <th class="text-end">
                            {{ __('dashboard.total') }} (USD)
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($sale->saleItems as $item)

                        <tr>
                            <td>
                                {{ $item->product?->name ?? __('dashboard.deleted_product') }}

                                @if($item->discount > 0)
                                    <small class="d-block">
                                        {{ __('dashboard.discount_label') }}
                                        {{ number_format($item->discount, 2) }} USD
                                    </small>
                                @endif
                            </td>

                            <td class="text-center">
                                {{ $item->quantity }}
                            </td>

                            <td class="text-end">
                                {{ number_format($item->price, 2) }}
                            </td>

                            <td class="text-end">
                                {{ number_format($item->total, 2) }}
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

            <hr>


            <div class="receipt-totals">

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.subtotal') }}:</span>
                    <span>{{ number_format($sale->subtotal, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between">
                    <span>{{ __('dashboard.discount_label') }}</span>
                    <span>{{ number_format($sale->discount, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between fw-bold fs-5 mt-2">
                    <span>{{ __('dashboard.total') }}:</span>
                    <span>{{ number_format($sale->total, 2) }} USD</span>
                </div>

                <div class="d-flex justify-content-between mt-2">
                    <span>{{ __('dashboard.total_in_lbp') }}:</span>

                    <strong>
                        {{ number_format(
                            (float) bcmul((string) $sale->total, $exchangeRate, 2),
                            0
                        ) }} LBP
                    </strong>
                </div>

                <div class="receipt-totals">

                    <div class="d-flex justify-content-between">
                        <span>{{ __('dashboard.remaining_label') }}</span>

                        <strong>
                            {{ number_format($sale->remaining_amount, 8) }} USD
                        </strong>
                    </div>

                    @if(bccomp($remainingUSD, '0', 8) > 0)

                        <div class="d-flex justify-content-between mt-2">
                            <span>{{ __('dashboard.remaining_in_lbp') }}:</span>

                            <strong>
                                {{ number_format((float) $remainingLBP, 0) }} LBP
                            </strong>
                        </div>

                    @endif

                    <div class="d-flex justify-content-between mt-2">
                        <span>{{ __('dashboard.status_colon') }}</span>

                        <strong>{{ $saleStatusLabel }}</strong>
                    </div>

                </div>

            </div>

            <hr>

            {{-- Payment History --}}
            {{-- <h6 class="fw-bold mb-2">
                {{ __('dashboard.payment_history') }}
            </h6>

            @if($payments->isNotEmpty())

                @foreach($payments as $payment)

                    <div class="payment-entry border rounded p-2 mb-2">

                        <div class="d-flex justify-content-between">
                            <strong>
                                {{ __('dashboard.payment') }}
                                #{{ $loop->iteration }}
                            </strong>

                            <span class="small text-muted">
                                {{ $payment->payment_date
                                    ? \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y h:i A')
                                    : '-' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_received') }}</span>

                            <strong>
                                {{ number_format((float) $payment->amount, 2) }}
                                {{ $payment->currency }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.exchange_rate') }}</span>

                            <span>
                                @if($payment->currency === 'LBP')
                                    {{ number_format((float) $payment->exchange_rate, 0) }}
                                    LBP
                                @else
                                    1 USD
                                @endif
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_in_usd') }}</span>

                            <span>
                                {{ number_format((float) $payment->amount_usd, 8) }}
                                USD
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.applied_to_invoice') }}</span>

                            <span>
                                {{ number_format(
                                    (float) ($payment->applied_amount_usd ?? $payment->amount_usd),
                                    8
                                ) }} USD
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.payment_method_colon') }}</span>

                            <span>
                                {{ $paymentMethodLabel($payment->payment_method) }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.received_by') }}</span>

                            <span>
                                {{ $payment->creator?->name ?? '-' }}
                            </span>
                        </div>

                    </div>

                @endforeach

            @else

                <p class="text-muted small">
                    {{ __('dashboard.no_payments_recorded') }}
                </p>

            @endif
            <hr> --}}

            {{-- Rounding Adjustments --}}
            {{-- <h6 class="fw-bold mb-2">
                {{ __('dashboard.rounding_adjustments') }}
            </h6>

            @if($adjustments->isNotEmpty())

                @foreach($adjustments as $adjustment)

                    <div class="border rounded p-2 mb-2">

                        <div class="d-flex justify-content-between">
                            <strong>
                                {{ $adjustment->type ?? __('dashboard.rounding_adjustment') }}
                            </strong>

                            <span class="small text-muted">
                                {{ $adjustment->created_at?->format('d/m/Y h:i A') ?? '-' }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount') }}</span>

                            <strong>
                                {{ number_format((float) ($adjustment->amount ?? 0), 2) }}
                                {{ $adjustment->currency ?? 'USD' }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>{{ __('dashboard.amount_in_usd') }}</span>

                            <span>
                                {{ number_format((float) ($adjustment->amount_usd ?? 0), 8) }}
                                USD
                            </span>
                        </div>

                        @if(!empty($adjustment->notes))
                            <div class="small mt-1">
                                {{ $adjustment->notes }}
                            </div>
                        @endif

                        <div class="d-flex justify-content-between small mt-1">
                            <span>{{ __('dashboard.recorded_by') }}</span>
                            <span>{{ $adjustment->creator?->name ?? '-' }}</span>
                        </div>

                    </div>

                @endforeach

            @else

                <p class="text-muted small">
                    {{ __('dashboard.no_rounding_adjustments') }}
                </p>

            @endif
            <hr> --}}

            {{-- Payment Summary --}}
            {{-- <h6 class="fw-bold mb-2">
                {{ __('dashboard.payment_summary') }}
            </h6> --}}

            {{-- <hr> --}}

            {{-- Footer --}}
            <div class="text-center small mt-3">

                <p class="fw-bold mb-1">
                    {{ __('dashboard.thank_you') }}
                </p>

                <p class="mb-0">
                    {{ __('dashboard.hope_to_see_again') }}
                </p>

                <p class="mb-0">PET ON SET</p>

            </div>

        </div>

    </div>

</div>

@endsection
