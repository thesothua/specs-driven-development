<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Livewire\AuditLogs\ViewAuditLogs;
use App\Livewire\Registers\ManageRegisters;
use App\Livewire\Staff\ManageStaff;
use App\Livewire\StoreContext\StoreSelector;
use App\Livewire\Stores\ManageStores;
use App\Models\AuditLog;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', static function (): RedirectResponse {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::livewire('/stores/select', StoreSelector::class)->name('stores.select');
    Route::view('/stores/unassigned', 'stores.unassigned')->name('stores.unassigned');

    Route::livewire('/stores', ManageStores::class)
        ->can('viewAny', Store::class)
        ->name('stores.index');

    Route::livewire('/staff', ManageStaff::class)
        ->can('viewAny', User::class)
        ->name('staff.index');

    Route::livewire('/audit-logs', ViewAuditLogs::class)
        ->can('viewAny', AuditLog::class)
        ->name('audit-logs.index');
});

Route::middleware(['auth', 'active.user', 'store.context'])->group(function (): void {
    Route::get('/dashboard', static function (ActiveStoreContext $activeStoreContext): View {
        $activeStore = $activeStoreContext->current();
        $activeRegisters = Register::query()
            ->active()
            ->where('store_id', $activeStore->id)
            ->orderBy('name')
            ->get();

        return view('dashboard', [
            'activeStore' => $activeStore,
            'activeRegisters' => $activeRegisters,
        ]);
    })->name('dashboard');

    Route::livewire('/registers', ManageRegisters::class)
        ->can('viewAny', Register::class)
        ->name('registers.index');
});
