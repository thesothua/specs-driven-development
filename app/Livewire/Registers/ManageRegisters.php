<?php

declare(strict_types=1);

namespace App\Livewire\Registers;

use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreContext\ActiveStoreContext;
use App\Services\Stores\RegisterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class ManageRegisters extends Component
{
    use WithPagination;

    public string $search = '';

    public string $storeFilter = '';

    public bool $showModal = false;

    public ?int $editingRegisterId = null;

    public ?int $formStoreId = null;

    public string $name = '';

    public string $code = '';

    public bool $isActive = true;

    public ?string $flashMessage = null;

    public function mount(ActiveStoreContext $activeStoreContext): void
    {
        $this->authorize('viewAny', Register::class);

        $activeStore = $activeStoreContext->current();
        $this->storeFilter = $activeStore !== null ? (string) $activeStore->id : '';
        $this->formStoreId = $activeStore?->id;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStoreFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(ActiveStoreContext $activeStoreContext): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $defaultStore = $this->resolveDefaultStore($actor, $activeStoreContext);

        $this->authorize('createForStore', [Register::class, $defaultStore]);

        $this->resetForm($defaultStore->id);
        $this->showModal = true;
    }

    public function openEdit(int $registerId): void
    {
        $register = Register::query()->findOrFail($registerId);
        $this->authorize('update', $register);

        $this->editingRegisterId = $register->id;
        $this->formStoreId = $register->store_id;
        $this->name = $register->name;
        $this->code = $register->code;
        $this->isActive = $register->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm(null);
    }

    public function save(RegisterService $registerService): void
    {
        /** @var User $actor */
        $actor = Auth::user();

        $this->code = Str::upper(trim($this->code));

        if ($this->editingRegisterId !== null) {
            $register = Register::query()->with('store')->findOrFail($this->editingRegisterId);
            $this->authorize('update', $register);
            $targetStore = $register->store;
            $this->formStoreId = $targetStore->id;
        } else {
            $this->validate([
                'formStoreId' => ['required', 'integer', 'exists:stores,id'],
            ]);

            $targetStore = Store::query()->findOrFail((int) $this->formStoreId);
            $this->authorize('createForStore', [Register::class, $targetStore]);
            $register = null;
        }

        $validated = $this->validate([
            'formStoreId' => ['required', 'integer', 'exists:stores,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('registers', 'code')
                    ->where('store_id', $targetStore->id)
                    ->ignore($this->editingRegisterId),
            ],
            'isActive' => ['boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'code' => $validated['code'],
            'is_active' => (bool) $validated['isActive'],
        ];

        if ($register instanceof Register) {
            $registerService->update($actor, $register, $payload);
            $this->flashMessage = "Register {$register->code} updated.";
        } else {
            $created = $registerService->create($actor, $targetStore, $payload);
            $this->flashMessage = "Register {$created->code} created in {$targetStore->code}.";
        }

        $this->closeModal();
    }

    public function toggleStatus(int $registerId, RegisterService $registerService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $register = Register::query()->with('store')->findOrFail($registerId);
        $this->authorize('toggleStatus', $register);

        $updated = $registerService->setActive($actor, $register, ! $register->is_active);
        $state = $updated->is_active ? 'activated' : 'deactivated';
        $this->flashMessage = "Register {$updated->code} {$state}.";
    }

    public function render(ActiveStoreContext $activeStoreContext): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        $accessibleStores = $actor->accessibleActiveStores();
        $allAccessibleStoreIds = $actor->isOwner()
            ? Store::query()->pluck('id')->all()
            : $actor->stores()->pluck('stores.id')->all();

        $query = Register::query()
            ->with('store')
            ->whereIn('store_id', $allAccessibleStoreIds);

        if ($this->storeFilter !== '' && is_numeric($this->storeFilter)) {
            $filteredStoreId = (int) $this->storeFilter;
            if (! in_array($filteredStoreId, $allAccessibleStoreIds, true)) {
                abort(403);
            }

            $query->where('store_id', $filteredStoreId);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term);
            });
        }

        $canManageAny = $accessibleStores->contains(
            static fn (Store $store): bool => $actor->can('createForStore', [Register::class, $store]),
        );

        return view('livewire.registers.manage-registers', [
            'registers' => $query->orderBy('store_id')->orderBy('name')->orderBy('id')->paginate(12),
            'accessibleStores' => $actor->isOwner()
                ? Store::query()->orderBy('name')->get()
                : $actor->stores()->orderBy('name')->get(),
            'activeStore' => $activeStoreContext->current($actor),
            'canManageRegisters' => $canManageAny,
        ]);
    }

    private function resolveDefaultStore(User $actor, ActiveStoreContext $activeStoreContext): Store
    {
        if ($this->storeFilter !== '' && is_numeric($this->storeFilter)) {
            return Store::query()->findOrFail((int) $this->storeFilter);
        }

        $activeStore = $activeStoreContext->current($actor);
        if ($activeStore instanceof Store) {
            return $activeStore;
        }

        $firstAccessible = $actor->accessibleActiveStores()->first();
        if (! $firstAccessible instanceof Store) {
            abort(403);
        }

        return $firstAccessible;
    }

    private function resetForm(?int $storeId): void
    {
        $this->editingRegisterId = null;
        $this->formStoreId = $storeId;
        $this->name = '';
        $this->code = '';
        $this->isActive = true;
        $this->resetValidation();
    }
}
