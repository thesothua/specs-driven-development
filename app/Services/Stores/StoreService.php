<?php

declare(strict_types=1);

namespace App\Services\Stores;

use App\Enums\AuditAction;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class StoreService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{name: string, code: string, address?: ?string, phone?: ?string, timezone?: string, is_active?: bool}  $data
     */
    public function create(User $actor, array $data): Store
    {
        return DB::transaction(function () use ($actor, $data): Store {
            $store = Store::query()->create([
                'name' => trim($data['name']),
                'code' => $data['code'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'timezone' => $data['timezone'] ?? 'UTC',
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->auditLogger->log(
                action: AuditAction::StoreCreated,
                actor: $actor,
                store: $store,
                auditable: $store,
                newValues: $this->snapshot($store),
            );

            return $store;
        });
    }

    /**
     * @param  array{name: string, code: string, address?: ?string, phone?: ?string, timezone?: string, is_active?: bool}  $data
     */
    public function update(User $actor, Store $store, array $data): Store
    {
        return DB::transaction(function () use ($actor, $store, $data): Store {
            $oldValues = $this->snapshot($store);

            $store->update([
                'name' => trim($data['name']),
                'code' => $data['code'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'timezone' => $data['timezone'] ?? 'UTC',
                'is_active' => (bool) ($data['is_active'] ?? $store->is_active),
            ]);

            $newValues = $this->snapshot($store);

            $this->auditLogger->log(
                action: AuditAction::StoreUpdated,
                actor: $actor,
                store: $store,
                auditable: $store,
                oldValues: $oldValues,
                newValues: $newValues,
            );

            if ($oldValues['is_active'] !== $newValues['is_active']) {
                $this->auditLogger->log(
                    action: AuditAction::StoreStatusChanged,
                    actor: $actor,
                    store: $store,
                    auditable: $store,
                    oldValues: ['is_active' => $oldValues['is_active']],
                    newValues: ['is_active' => $newValues['is_active']],
                );
            }

            return $store;
        });
    }

    public function setActive(User $actor, Store $store, bool $isActive): Store
    {
        return DB::transaction(function () use ($actor, $store, $isActive): Store {
            $previous = $store->is_active;

            if ($previous === $isActive) {
                return $store;
            }

            $store->update(['is_active' => $isActive]);

            $this->auditLogger->log(
                action: AuditAction::StoreStatusChanged,
                actor: $actor,
                store: $store,
                auditable: $store,
                oldValues: ['is_active' => $previous],
                newValues: ['is_active' => $isActive],
            );

            return $store;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Store $store): array
    {
        return [
            'name' => $store->name,
            'code' => $store->code,
            'address' => $store->address,
            'phone' => $store->phone,
            'timezone' => $store->timezone,
            'is_active' => $store->is_active,
        ];
    }
}
