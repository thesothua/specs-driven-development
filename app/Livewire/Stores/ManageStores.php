<?php

declare(strict_types=1);

namespace App\Livewire\Stores;

use App\Models\Store;
use App\Models\User;
use App\Services\Stores\StoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class ManageStores extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showModal = false;

    public ?int $editingStoreId = null;

    public string $name = '';

    public string $code = '';

    public ?string $address = null;

    public ?string $phone = null;

    public string $timezone = 'UTC';

    public bool $isActive = true;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Store::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Store::class);

        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $storeId): void
    {
        $store = Store::query()->findOrFail($storeId);
        $this->authorize('update', $store);

        $this->editingStoreId = $store->id;
        $this->name = $store->name;
        $this->code = $store->code;
        $this->address = $store->address;
        $this->phone = $store->phone;
        $this->timezone = $store->timezone;
        $this->isActive = $store->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function save(StoreService $storeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();

        if ($this->editingStoreId !== null) {
            $store = Store::query()->findOrFail($this->editingStoreId);
            $this->authorize('update', $store);
        } else {
            $this->authorize('create', Store::class);
            $store = null;
        }

        $this->code = Str::upper(trim($this->code));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('stores', 'code')->ignore($this->editingStoreId),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:32'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'isActive' => ['boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'code' => $validated['code'],
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'timezone' => $validated['timezone'],
            'is_active' => (bool) $validated['isActive'],
        ];

        if ($store instanceof Store) {
            $storeService->update($actor, $store, $payload);
            $this->flashMessage = "Store {$store->code} updated.";
        } else {
            $created = $storeService->create($actor, $payload);
            $this->flashMessage = "Store {$created->code} created.";
        }

        $this->closeModal();
    }

    public function toggleStatus(int $storeId, StoreService $storeService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $store = Store::query()->findOrFail($storeId);
        $this->authorize('toggleStatus', $store);

        $updated = $storeService->setActive($actor, $store, ! $store->is_active);
        $state = $updated->is_active ? 'activated' : 'deactivated';
        $this->flashMessage = "Store {$updated->code} {$state}.";
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        $query = $actor->isOwner()
            ? Store::query()
            : $actor->stores()->getQuery();

        $query->withCount(['registers', 'users']);

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term);
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('livewire.stores.manage-stores', [
            'stores' => $query->orderBy('name')->orderBy('id')->paginate(10),
            'canManageStores' => $actor->can('create', Store::class),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingStoreId = null;
        $this->name = '';
        $this->code = '';
        $this->address = null;
        $this->phone = null;
        $this->timezone = 'UTC';
        $this->isActive = true;
        $this->resetValidation();
    }
}
