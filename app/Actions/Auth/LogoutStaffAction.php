<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\AuditAction;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutStaffAction
{
    public function __construct(
        private readonly ActiveStoreContext $activeStoreContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(Request $request): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $activeStore = $this->activeStoreContext->current($user);

            $this->auditLogger->log(
                action: AuditAction::Logout,
                actor: $user,
                store: $activeStore,
                auditable: $user,
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
