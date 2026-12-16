<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('exchange rate page shows the current USD to LBP rate', function () {
    Setting::query()->create([
        'key' => 'usd_to_lbp',
        'value' => '89500',
    ]);

    $response = $this->actingAs(User::factory()->create())
        ->get('/en/settings/exchange-rate');

    $response->assertOk()
        ->assertSee('Exchange rate')
        ->assertSee('89500');
});

test('exchange rate can be updated', function () {
    $response = $this->actingAs(User::factory()->create())
        ->put('/en/settings/exchange-rate', [
            'exchange_rate' => '89500.25',
        ]);

    $response->assertRedirect('/en/settings/exchange-rate');
    $this->assertDatabaseHas('settings', [
        'key' => 'usd_to_lbp',
        'value' => '89500.25',
    ]);
});

test('exchange rate must be a positive number with no more than six decimal places', function () {
    $response = $this->actingAs(User::factory()->create())
        ->from('/en/settings/exchange-rate')
        ->put('/en/settings/exchange-rate', [
            'exchange_rate' => '0',
        ]);

    $response->assertSessionHasErrors('exchange_rate');
    $this->assertDatabaseMissing('settings', ['key' => 'usd_to_lbp']);
});
