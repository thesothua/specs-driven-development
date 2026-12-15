<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Store, $this>
     */
    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class)->withTimestamps();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isOwner(): bool
    {
        return $this->hasRole(StaffRole::Owner->value);
    }

    public function isStoreManager(): bool
    {
        return $this->hasRole(StaffRole::StoreManager->value);
    }

    public function isCashier(): bool
    {
        return $this->hasRole(StaffRole::Cashier->value);
    }

    public function primaryRoleName(): ?string
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->first()?->name;
        }

        return $this->getRoleNames()->first();
    }

    public function hasStoreAccess(Store|int $store): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isOwner()) {
            return true;
        }

        $storeId = $store instanceof Store ? $store->id : $store;

        if ($this->relationLoaded('stores')) {
            return $this->stores->contains('id', $storeId);
        }

        return $this->stores()->whereKey($storeId)->exists();
    }

    /**
     * @return Collection<int, Store>
     */
    public function accessibleActiveStores(): Collection
    {
        if (! $this->is_active) {
            return new Collection;
        }

        if ($this->isOwner()) {
            return Store::query()->active()->orderBy('name')->get();
        }

        return $this->stores()->active()->orderBy('name')->get();
    }
}
