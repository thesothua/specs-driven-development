<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\RegisterPolicy;
use App\Policies\StorePolicy;
use App\Policies\UserPolicy;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Store::class, StorePolicy::class);
        Gate::policy(Register::class, RegisterPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        RateLimiter::for('login', static function (Request $request): Limit {
            $email = Str::transliterate(Str::lower((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        ViewFacade::composer(['layouts.app', 'layouts::app', '*::app'], static function (View $view): void {
            $user = Auth::user();

            if ($user instanceof User) {
                $user->loadMissing('roles');
            }

            $activeStore = app(ActiveStoreContext::class)->current($user instanceof User ? $user : null);

            $view->with([
                'currentUser' => $user,
                'currentUserRole' => $user instanceof User ? $user->primaryRoleName() : null,
                'activeStore' => $activeStore,
            ]);
        });
    }
}
