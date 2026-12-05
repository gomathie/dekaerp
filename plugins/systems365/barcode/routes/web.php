<?php

use Filament\Http\Middleware\SetUpPanel;
use Illuminate\Support\Facades\Route;
use Systems365\Barcode\Http\Middleware\Authenticate;
use Systems365\Barcode\Livewire\Adjustments;
use Systems365\Barcode\Livewire\Auth\Login;
use Systems365\Barcode\Livewire\Dashboard;
use Systems365\Barcode\Livewire\Operation;
use Systems365\Barcode\Livewire\Transfers;
use Systems365\NativephpRemote\Http\Middleware\PersistNativeShell;
use Systems365\NativephpRemote\Http\Middleware\RenderHostedNativeUi;

Route::middleware(['web', PersistNativeShell::class, RenderHostedNativeUi::class])->group(function (): void {
    Route::get('barcode', function () {
        if (auth()->check()) {
            return redirect()->route('barcode.dashboard');
        }

        return redirect()->route('barcode.login');
    });
});

Route::middleware(['web', PersistNativeShell::class, RenderHostedNativeUi::class, SetUpPanel::class.':admin'])->prefix('admin/barcode')->name('barcode.')->group(function (): void {
    Route::get('/login', Login::class)->name('login');

    Route::middleware([Authenticate::class, 'plugin.entitlement:barcode'])->group(function (): void {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/inventory-adjustments', Adjustments::class)->name('adjustments');
        Route::get('/operations/{operationType}', Transfers::class)->name('transfers');
        Route::get('/operations/{operationType}/transfers/{operation}', Operation::class)->name('operation');
    });
});
