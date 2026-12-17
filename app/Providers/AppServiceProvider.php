<?php

namespace App\Providers;

use App\Models\InsertionOrder;
use App\Models\MailSetting;
use App\Observers\InsertionOrderObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Route::pushMiddlewareToGroup('web', \App\Http\Middleware\EnsureModuleEnabled::class);
        InsertionOrder::observe(InsertionOrderObserver::class);
        MailSetting::applyRuntimeConfig();
        //
    }
}
