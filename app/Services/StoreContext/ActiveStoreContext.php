<?php

declare(strict_types=1);

namespace App\Services\StoreContext;

use App\Enums\AuditAction;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class ActiveStoreContext
{
    public const SESSION_KEY = 'active_store_id';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function current(?User $user = null): ?Store
    {
        $user ??= Auth::user();

        if (! $user instanceof User || ! $user->is_active) {
            $this->clear();

            return null;
        }

        $storeId = session(self::SESSION_KEY);

        if (! is_numeric($storeId)) {
            return null;
        }

        $store = Store::query()->active()->find((int) $storeId);

        if (! $store instanceof Store || ! $user->hasStoreAccess($store)) {
            $this->clear();

            return null;
        }

        return $store;
    }

    public function resolveAfterLogin(User $user): ?Store
    {
        $accessibleStores = $user->accessibleActiveStores();

        if ($accessibleStores->count() === 1) {
            $store = $accessibleStores->first();
            session()->put(self::SESSION_KEY, $store->id);

            return $store;
        }

        $this->clear();

        return null;
    }

    /**
     * @throws AuthorizationException
     */
    public function switchTo(User $user, Store $store): Store
    {
        if (! $user->is_active || ! $store->is_active || ! $user->hasStoreAccess($store)) {
            throw new AuthorizationException('You are not authorized to access the selected store.');
        }

        $previousStoreId = session(self::SESSION_KEY);

        session()->put(self::SESSION_KEY, $store->id);

        if ((int) $previousStoreId !== $store->id) {
            $this->auditLogger->log(
                action: AuditAction::ActiveStoreSwitched,
                actor: $user,
                store: $store,
                auditable: $store,
                oldValues: ['store_id' => $previousStoreId !== null ? (int) $previousStoreId : null],
                newValues: ['store_id' => $store->id, 'store_code' => $store->code],
            );
        }

        return $store;
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
