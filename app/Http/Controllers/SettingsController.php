<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const EXCHANGE_RATE_KEY = 'usd_to_lbp';

    public function editExchangeRate(): View
    {
        $exchangeRate = Setting::query()
            ->where('key', self::EXCHANGE_RATE_KEY)
            ->value('value');

        return view('dashboard.settings.edit', compact('exchangeRate'));
    }

    public function updateExchangeRate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'decimal:0,6', 'max:999999999999'],
        ], [
            'exchange_rate.required' => __('dashboard.exchange_rate_required'),
            'exchange_rate.numeric' => __('dashboard.exchange_rate_required'),
            'exchange_rate.gt' => __('dashboard.exchange_rate_required'),
            'exchange_rate.decimal' => __('dashboard.exchange_rate_required'),
            'exchange_rate.max' => __('dashboard.exchange_rate_required'),
        ]);

        Setting::query()->updateOrCreate(
            ['key' => self::EXCHANGE_RATE_KEY],
            ['value' => $validated['exchange_rate']],
        );

        return redirect()
            ->route('settings.edit')
            ->with('success', __('dashboard.exchange_rate_updated'));
    }
}
