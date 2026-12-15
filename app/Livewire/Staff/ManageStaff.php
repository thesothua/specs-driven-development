<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Enums\StaffRole;
use App\Models\Store;
use App\Models\User;
use App\Services\Staff\StaffManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class ManageStaff extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public bool $showModal = false;

    public ?int $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = StaffRole::Cashier->value;

    /** @var array<int, int> */
    public array $selectedStoreIds = [];

    public bool $isActive = true;

    public ?string $flashMessage = null;

    public ?string $errorBanner = null;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', User::class);

        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $userId): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $target = User::query()->with(['roles', 'stores'])->findOrFail($userId);

        $this->authorize('update', $target);

        $this->editingUserId = $target->id;
        $this->name = $target->name;
        $this->email = $target->email;
        $this->password = '';
        $this->role = $target->primaryRoleName() ?? StaffRole::Cashier->value;
        $this->isActive = $target->is_active;

        $targetStoreIds = $target->stores->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        if ($actor->isOwner()) {
            $this->selectedStoreIds = $targetStoreIds;
        } else {
            $managerStoreIds = $actor->stores()->pluck('stores.id')->map(static fn ($id): int => (int) $id)->all();
            $this->selectedStoreIds = array_values(array_intersect($targetStoreIds, $managerStoreIds));
        }

        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function save(StaffManagementService $staffService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->errorBanner = null;

        if ($this->editingUserId !== null) {
            $target = User::query()->with('roles')->findOrFail($this->editingUserId);
            $this->authorize('update', $target);
        } else {
            $this->authorize('create', User::class);
            $target = null;
        }

        $this->email = Str::lower(trim($this->email));

        $passwordRules = $target === null
            ? ['required', 'string', 'min:8']
            : ['nullable', 'string', 'min:8'];

        $storeSelectionRules = (! $actor->isOwner() && $target === null)
            ? ['required', 'array', 'min:1']
            : ['array'];

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'password' => $passwordRules,
            'role' => ['required', 'string', Rule::in(StaffRole::values())],
            'selectedStoreIds' => $storeSelectionRules,
            'selectedStoreIds.*' => ['integer', 'exists:stores,id'],
            'isActive' => ['boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? '',
            'role' => $validated['role'],
            'store_ids' => $validated['selectedStoreIds'] ?? [],
            'is_active' => (bool) $validated['isActive'],
        ];

        if ($target instanceof User) {
            $updated = $staffService->update($actor, $target, $payload);
            $this->flashMessage = "Staff account {$updated->name} updated.";
        } else {
            $created = $staffService->create($actor, $payload);
            $this->flashMessage = "Staff account {$created->name} created.";
        }

        $this->closeModal();
    }

    public function toggleStatus(int $userId, StaffManagementService $staffService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->errorBanner = null;
        $this->flashMessage = null;

        $target = User::query()->with('roles')->findOrFail($userId);
        $this->authorize('toggleStatus', $target);

        try {
            $updated = $staffService->setActive($actor, $target, ! $target->is_active);
            $state = $updated->is_active ? 'activated' : 'deactivated';
            $this->flashMessage = "Staff account {$updated->name} {$state}.";
        } catch (ValidationException $exception) {
            $this->errorBanner = collect($exception->errors())->flatten()->first();
        }
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = Auth::user();

        $query = User::query()->with(['roles', 'stores']);

        if (! $actor->isOwner()) {
            $actorStoreIds = $actor->stores()->pluck('stores.id')->all();

            $query->whereHas('roles', static function ($q): void {
                $q->where('name', StaffRole::Cashier->value);
            })->whereHas('stores', static function ($q) use ($actorStoreIds): void {
                $q->whereIn('stores.id', $actorStoreIds);
            });
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        if ($this->roleFilter !== '' && in_array($this->roleFilter, StaffRole::values(), true)) {
            $roleName = $this->roleFilter;
            $query->whereHas('roles', static function ($q) use ($roleName): void {
                $q->where('name', $roleName);
            });
        }

        $assignableRoles = $actor->isOwner()
            ? StaffRole::cases()
            : [StaffRole::Cashier];

        $assignableStores = $actor->isOwner()
            ? Store::query()->orderBy('name')->get()
            : $actor->stores()->orderBy('name')->get();

        return view('livewire.staff.manage-staff', [
            'staffMembers' => $query->orderBy('name')->orderBy('id')->paginate(12),
            'assignableRoles' => $assignableRoles,
            'assignableStores' => $assignableStores,
            'allRoles' => StaffRole::cases(),
            'canManageStaff' => $actor->can('create', User::class),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->role = StaffRole::Cashier->value;
        $this->selectedStoreIds = [];
        $this->isActive = true;
        $this->resetValidation();
    }
}
