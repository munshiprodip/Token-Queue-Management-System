<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\OrganizationLogoController;
use App\Http\Controllers\ReportExportController;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\CounterManager;
use App\Livewire\Admin\CounterPerformanceReport;
use App\Livewire\Admin\DailySummaryReport;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DisplaySettingsManager;
use App\Livewire\Admin\IssuerManager;
use App\Livewire\Admin\OrganizationSettingsManager;
use App\Livewire\Admin\ServiceManager;
use App\Livewire\Admin\ServiceTokenResetManager;
use App\Livewire\Admin\TokenDetailsReport;
use App\Livewire\Admin\TokenPrintSettingsManager;
use App\Livewire\Admin\UserManager;
use App\Livewire\Admin\VoiceSettingsManager;
use App\Livewire\Counter\QueueConsole;
use App\Livewire\Kiosk\SelfServiceKiosk;
use App\Livewire\Manual\HelpCenter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->role->homeRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::get('/display', [DisplayController::class, 'show'])->name('display.show');
Route::get('/display/poll', [DisplayController::class, 'poll'])->name('display.poll');
Route::get('/kiosk/{slug}', SelfServiceKiosk::class)->name('kiosk.show');
Route::get('/organization/logo', [OrganizationLogoController::class, 'show'])->name('organization.logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile/password', [AuthController::class, 'showPasswordForm'])->name('profile.password');
    Route::post('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/manual', HelpCenter::class)->name('manual.index');
    Route::get('/manual/{chapter}', HelpCenter::class)->name('manual.show');

    Route::prefix('admin')->name('admin.')->middleware('role:ADMIN')->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/categories', CategoryManager::class)->name('categories');
        Route::get('/services', ServiceManager::class)->name('services');
        Route::get('/issuers', IssuerManager::class)->name('issuers');
        Route::get('/counters', CounterManager::class)->name('counters');
        Route::get('/users', UserManager::class)->name('users');

        Route::get('/reports/daily', DailySummaryReport::class)->name('reports.daily');
        Route::get('/reports/daily/csv', [ReportExportController::class, 'dailyCsv'])->name('reports.daily.csv');

        Route::get('/reports/tokens', TokenDetailsReport::class)->name('reports.tokens');
        Route::get('/reports/tokens/csv', [ReportExportController::class, 'tokensCsv'])->name('reports.tokens.csv');

        Route::get('/reports/counters', CounterPerformanceReport::class)->name('reports.counters');
        Route::get('/reports/counters/csv', [ReportExportController::class, 'countersCsv'])->name('reports.counters.csv');

        Route::get('/reports/reset-service-tokens', ServiceTokenResetManager::class)->name('reports.reset-service-tokens');

        Route::get('/settings/organization', OrganizationSettingsManager::class)->name('settings.organization');
        Route::get('/settings/token-print', TokenPrintSettingsManager::class)->name('settings.token-print');
        Route::get('/settings/voice', VoiceSettingsManager::class)->name('settings.voice');
        Route::get('/settings/display', DisplaySettingsManager::class)->name('settings.display');
    });

    Route::prefix('counter')->name('counter.')->middleware('role:COUNTER_OPERATOR')->group(function () {
        Route::get('/queue', QueueConsole::class)->name('queue');
    });
});
