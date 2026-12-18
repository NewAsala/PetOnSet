<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class]);
        $middleware->redirectGuestsTo(function (Request $request): string {
            $locales = config('localization.locales');
            $locale = $request->route('locale')
                ?? $request->session()->get('locale', config('app.locale'));

            if (! is_string($locale) || ! array_key_exists($locale, $locales)) {
                $locale = config('app.fallback_locale');
            }

            return route('login', ['locale' => $locale]);
        });
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('products:send-expiry-alerts')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
