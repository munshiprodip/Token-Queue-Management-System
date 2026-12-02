<?php

namespace App\Providers;

use App\Services\OrganizationSettingsService;
use App\Services\TokenPrintSettingsService;
use App\Services\VoiceSettingsService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OrganizationSettingsService::class);
        $this->app->singleton(TokenPrintSettingsService::class);
        $this->app->singleton(VoiceSettingsService::class);
    }

    public function boot(): void
    {
        View::composer('*', function ($view): void {
            if (! $view->offsetExists('org')) {
                $view->with('org', app(OrganizationSettingsService::class)->current());
            }
            if (! $view->offsetExists('printSettings')) {
                $view->with('printSettings', app(TokenPrintSettingsService::class)->current());
            }
        });
    }
}
