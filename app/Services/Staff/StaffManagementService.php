<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffManagementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, role: string, store_ids?: array<int, int|string>, is_active?: bool}  $data
     *
     * @throws AuthorizationException
     */
    public function create(User $actor, array $data): User
    {
        if (! $actor->can('create', User::class)) {
            throw new AuthorizationException('You are not authorized to create staff accounts.');
        }

        $role = StaffRole::from($data['role']);
        $requestedStoreIds = $this->normalizeIds($data['store_ids'] ?? []);

        $this->guardRoleAndStoresForActor($actor, $role, $requestedStoreIds);

        return DB::transaction(function () use ($actor, $data, $role, $requestedStoreIds): User {
            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $user->syncRoles([$role->value]);
            $user->stores()->sync($requestedStoreIds);

            $this->auditLogger->log(
                action: AuditAction::StaffCreated,
                actor: $actor,
                store: $this->resolveAuditStore($requestedStoreIds),
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'role' => $role->value,
                    'store_ids' => $requestedStoreIds,
                ],
            );

            return $user->load(['roles', 'stores']);
        });
    }

    /**
     * @param  array{name: string, email: string, password?: ?string, role: string, store_ids?: array<int, int|string>, is_active?: bool}  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function update(User $actor, User $target, array $data): User
    {
        if (! $actor->can('update', $target)) {
            throw new AuthorizationException('You are not authorized to update this staff account.');
        }

        $newRole = StaffRole::from($data['role']);
        $requestedStoreIds = $this->normalizeIds($data['store_ids'] ?? []);
        $existingStoreIds = $target->stores()->pluck('stores.id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();

        $this->guardRoleAndStoresForActor($actor, $newRole, $requestedStoreIds, $existingStoreIds);

        $finalStoreIds = $this->resolveFinalStoreIds($actor, $requestedStoreIds, $existingStoreIds);
        $newIsActive = (bool) ($data['is_active'] ?? $target->is_active);

        return DB::transaction(function () use ($actor, $target, $data, $newRole, $existingStoreIds, $finalStoreIds, $newIsActive): User {
            $lockedTarget = User::query()->with('roles')->lockForUpdate()->findOrFail($target->id);
            $previousRole = $lockedTarget->primaryRoleName();
            $previousIsActive = $lockedTarget->is_active;

            $this->guardSoleActiveOwner(
                target: $lockedTarget,
                removingOwnerRole: $previousRole === StaffRole::Owner->value && $newRole !== StaffRole::Owner,
                deactivating: $previousIsActive && ! $newIsActive,
            );

            $oldBasic = [
                'name' => $lockedTarget->name,
                'email' => $lockedTarget->email,
            ];

            $attributes = [
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'is_active' => $newIsActive,
            ];

            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $lockedTarget->update($attributes);

            $newBasic = [
                'name' => $lockedTarget->name,
                'email' => $lockedTarget->email,
            ];

            $auditStore = $this->resolveAuditStore($finalStoreIds);

            if ($oldBasic !== $newBasic || ! empty($data['password'])) {
                $this->auditLogger->log(
                    action: AuditAction::StaffUpdated,
                    actor: $actor,
                    store: $auditStore,
                    auditable: $lockedTarget,
                    oldValues: $oldBasic,
                    newValues: array_merge($newBasic, ! empty($data['password']) ? ['password_changed' => true] : []),
                );
            }

            if ($previousIsActive !== $newIsActive) {
                $this->auditLogger->log(
                    action: AuditAction::StaffStatusChanged,
                    actor: $actor,
                    store: $auditStore,
                    auditable: $lockedTarget,
                    oldValues: ['is_active' => $previousIsActive],
                    newValues: ['is_active' => $newIsActive],
                );
            }

            if ($previousRole !== $newRole->value) {
                $lockedTarget->syncRoles([$newRole->value]);

                $this->auditLogger->log(
                    action: AuditAction::StaffRoleChanged,
                    actor: $actor,
                    store: $auditStore,
                    auditable: $lockedTarget,
                    oldValues: ['role' => $previousRole],
                    newValues: ['role' => $newRole->value],
                );
            }

            if ($existingStoreIds !== $finalStoreIds) {
                $lockedTarget->stores()->sync($finalStoreIds);

                $this->auditLogger->log(
                    action: AuditAction::StaffStoresUpdated,
                    actor: $actor,
                    store: $auditStore,
                    auditable: $lockedTarget,
                    oldValues: ['store_ids' => $existingStoreIds],
                    newValues: ['store_ids' => $finalStoreIds],
                );
            }

            return $lockedTarget->load(['roles', 'stores']);
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function setActive(User $actor, User $target, bool $isActive): User
    {
        if (! $actor->can('toggleStatus', $target)) {
            throw new AuthorizationException('You are not authorized to change this staff account status.');
        }

        return DB::transaction(function () use ($actor, $target, $isActive): User {
            $lockedTarget = User::query()->with('roles')->lockForUpdate()->findOrFail($target->id);
            $previous = $lockedTarget->is_active;

            if ($previous === $isActive) {
                return $lockedTarget;
            }

            $this->guardSoleActiveOwner(
                target: $lockedTarget,
                removingOwnerRole: false,
                deactivating: ! $isActive,
            );

            $lockedTarget->update(['is_active' => $isActive]);

            $storeIds = $lockedTarget->stores()->pluck('stores.id')->map(static fn ($id): int => (int) $id)->all();

            $this->auditLogger->log(
                action: AuditAction::StaffStatusChanged,
                actor: $actor,
                store: $this->resolveAuditStore($storeIds),
                auditable: $lockedTarget,
                oldValues: ['is_active' => $previous],
                newValues: ['is_active' => $isActive],
            );

            return $lockedTarget->load(['roles', 'stores']);
        });
    }

    /**
     * @param  array<int, int>  $requestedStoreIds
     * @param  array<int, int>  $existingStoreIds
     *
     * @throws AuthorizationException
     */
    private function guardRoleAndStoresForActor(
        User $actor,
        StaffRole $targetRole,
        array $requestedStoreIds,
        array $existingStoreIds = [],
    ): void {
        if ($actor->isOwner()) {
            return;
        }

        if ($targetRole !== StaffRole::Cashier) {
            throw new AuthorizationException('Store Managers may only assign the Cashier role.');
        }

        $actorStoreIds = $actor->stores()->pluck('stores.id')->map(static fn ($id): int => (int) $id)->all();

        $unauthorizedAdditions = array_diff($requestedStoreIds, $actorStoreIds, $existingStoreIds);

        if ($unauthorizedAdditions !== []) {
            throw new AuthorizationException('You may only assign stores that you manage.');
        }

        if ($existingStoreIds === [] && array_intersect($requestedStoreIds, $actorStoreIds) === []) {
            throw new AuthorizationException('Cashier accounts created by a Store Manager must be assigned to at least one managed store.');
        }
    }

    /**
     * @param  array<int, int>  $requestedStoreIds
     * @param  array<int, int>  $existingStoreIds
     * @return array<int, int>
     */
    private function resolveFinalStoreIds(User $actor, array $requestedStoreIds, array $existingStoreIds): array
    {
        if ($actor->isOwner()) {
            return $requestedStoreIds;
        }

        $actorStoreIds = $actor->stores()->pluck('stores.id')->map(static fn ($id): int => (int) $id)->all();
        $preservedExternalStores = array_values(array_diff($existingStoreIds, $actorStoreIds));
        $managedSelections = array_values(array_intersect($requestedStoreIds, $actorStoreIds));

        $merged = array_values(array_unique(array_merge($preservedExternalStores, $managedSelections)));
        sort($merged);

        return $merged;
    }

    /**
     * @throws ValidationException
     */
    private function guardSoleActiveOwner(User $target, bool $removingOwnerRole, bool $deactivating): void
    {
        if (! ($target->isOwner() && $target->is_active && ($removingOwnerRole || $deactivating))) {
            return;
        }

        $activeOwnerCount = User::query()
            ->whereHas('roles', static function ($query): void {
                $query->where('name', StaffRole::Owner->value);
            })
            ->where('is_active', true)
            ->lockForUpdate()
            ->count();

        if ($activeOwnerCount <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Cannot deactivate or remove the Owner role from the sole remaining active Owner.',
            ]);
        }
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function normalizeIds(array $ids): array
    {
        $normalized = array_values(array_unique(array_map(static fn (int|string $id): int => (int) $id, array_filter($ids, static fn ($id): bool => is_numeric($id)))));
        sort($normalized);

        return $normalized;
    }

    /**
     * @param  array<int, int>  $storeIds
     */
    private function resolveAuditStore(array $storeIds): ?Store
    {
        if (count($storeIds) !== 1) {
            return null;
        }

        return Store::query()->find($storeIds[0]);
    }
}
