<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\AuditAction;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticateStaffAction
{
    public function __construct(
        private readonly ActiveStoreContext $activeStoreContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws ValidationException
     */
    public function execute(Request $request, string $email, string $password, bool $remember = false): ?Store
    {
        $normalizedEmail = Str::lower(trim($email));
        $user = User::query()->where('email', $normalizedEmail)->first();

        if (! $user instanceof User || ! Hash::check($password, $user->password)) {
            $this->auditLogger->log(
                action: AuditAction::LoginFailed,
                actor: $user,
                newValues: [
                    'email' => $normalizedEmail,
                    'reason' => 'invalid_credentials',
                ],
            );

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            $this->auditLogger->log(
                action: AuditAction::LoginFailed,
                actor: $user,
                newValues: [
                    'email' => $normalizedEmail,
                    'reason' => 'inactive_account',
                ],
            );

            throw ValidationException::withMessages([
                'email' => 'Your staff account is inactive. Please contact an administrator.',
            ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $activeStore = $this->activeStoreContext->resolveAfterLogin($user);

        $this->auditLogger->log(
            action: AuditAction::LoginSucceeded,
            actor: $user,
            store: $activeStore,
            auditable: $user,
        );

        return $activeStore;
    }
}
