<?php

declare(strict_types=1);

namespace App\Services\Stores;

use App\Enums\AuditAction;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RegisterService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string, code: string, is_active?: bool}  $data
     *
     * @throws AuthorizationException
     */
    public function create(User $actor, Store $store, array $data): Register
    {
        if (! $actor->can('createForStore', [Register::class, $store])) {
            throw new AuthorizationException('You are not authorized to manage registers for this store.');
        }

        return DB::transaction(function () use ($actor, $store, $data): Register {
            $register = Register::query()->create([
                'store_id' => $store->id,
                'name' => trim($data['name']),
                'code' => $data['code'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogger->log(
                action: AuditAction::RegisterCreated,
                actor: $actor,
                store: $store,
                auditable: $register,
                newValues: $this->snapshot($register),
            );

            return $register;
        });
    }

    /**
     * @param  array{name: string, code: string, is_active?: bool}  $data
     *
     * @throws AuthorizationException
     */
    public function update(User $actor, Register $register, array $data): Register
    {
        if (! $actor->can('update', $register)) {
            throw new AuthorizationException('You are not authorized to update this register.');
        }

        return DB::transaction(function () use ($actor, $register, $data): Register {
            $oldValues = $this->snapshot($register);

            $register->update([
                'name' => trim($data['name']),
                'code' => $data['code'],
                'is_active' => (bool) ($data['is_active'] ?? $register->is_active),
            ]);

            $newValues = $this->snapshot($register);
            $store = $register->store;

            $this->auditLogger->log(
                action: AuditAction::RegisterUpdated,
                actor: $actor,
                store: $store,
                auditable: $register,
                oldValues: $oldValues,
                newValues: $newValues,
            );

            if ($oldValues['is_active'] !== $newValues['is_active']) {
                $this->auditLogger->log(
                    action: AuditAction::RegisterStatusChanged,
                    actor: $actor,
                    store: $store,
                    auditable: $register,
                    oldValues: ['is_active' => $oldValues['is_active']],
                    newValues: ['is_active' => $newValues['is_active']],
                );
            }

            return $register;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function setActive(User $actor, Register $register, bool $isActive): Register
    {
        if (! $actor->can('toggleStatus', $register)) {
            throw new AuthorizationException('You are not authorized to change this register status.');
        }

        return DB::transaction(function () use ($actor, $register, $isActive): Register {
            $previous = $register->is_active;

            if ($previous === $isActive) {
                return $register;
            }

            $register->update(['is_active' => $isActive]);

            $this->auditLogger->log(
                action: AuditAction::RegisterStatusChanged,
                actor: $actor,
                store: $register->store,
                auditable: $register,
                oldValues: ['is_active' => $previous],
                newValues: ['is_active' => $isActive],
            );

            return $register;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Register $register): array
    {
        return [
            'store_id' => $register->store_id,
            'name' => $register->name,
            'code' => $register->code,
            'is_active' => $register->is_active,
        ];
    }
}
