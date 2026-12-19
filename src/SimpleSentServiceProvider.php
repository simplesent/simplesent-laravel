<?php

namespace SimpleSent\Laravel;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SimpleSentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SimpleSent::class, fn ($app) => new SimpleSent(
            (string) $app['config']->get('services.simplesent.key'),
            (string) $app['config']->get('services.simplesent.url', 'https://api.simplesent.com'),
        ));
    }

    public function boot(): void
    {
        Mail::extend('simplesent', fn () => new SimpleSentTransport($this->app->make(SimpleSent::class)));

        // Not in the `web` group, so no CSRF check. The signature is the check.
        if ($this->app['config']->get('services.simplesent.webhook_secret')) {
            Route::post('simplesent/webhook', WebhookController::class)->name('simplesent.webhook');
        }
    }
}
