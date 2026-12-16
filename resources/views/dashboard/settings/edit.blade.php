@extends('layouts.app')

@section('content')
    @php
        $breadcrumbItems = [
            ['label' => __('dashboard.settings')],
            ['label' => __('dashboard.exchange_rate')],
        ];
    @endphp

    <div class="py-5">
        <div class="row g-4 align-items-center">
            <div class="col">
                @include('components.breadcrumb', ['items' => $breadcrumbItems])
                <h1 class="h3 m-0">{{ __('dashboard.exchange_rate') }}</h1>
                <p class="text-muted mt-2 mb-0">{{ __('dashboard.exchange_rate_description') }}</p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.exchange-rate.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-body p-4 p-lg-5">
                <div class="mb-4">
                    <h2 class="h5 mb-1">{{ __('dashboard.exchange_rate') }}</h2>
                    <p class="text-muted mb-0">{{ __('dashboard.exchange_rate_help') }}</p>
                </div>

                <div class="row">
                    <div class="col-md-6 col-lg-5">
                        <label for="exchange_rate" class="form-label">
                            {{ __('dashboard.usd_to_lbp_rate') }}
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">1 USD =</span>
                            <input
                                type="number"
                                name="exchange_rate"
                                id="exchange_rate"
                                class="form-control @error('exchange_rate') is-invalid @enderror"
                                value="{{ old('exchange_rate', $exchangeRate) }}"
                                min="0.000001"
                                step="0.000001"
                                inputmode="decimal"
                                required
                                autofocus
                            >
                            <span class="input-group-text">LBP</span>
                            @error('exchange_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-white d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    {{ __('dashboard.save_changes') }}
                </button>
            </div>
        </div>
    </form>
@endsection