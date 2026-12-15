<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Staff &amp; Access Control</h1>
            <p class="mt-1 text-sm text-slate-500">Provision staff accounts, assign roles, and enforce store-level access.</p>
        </div>

        @if ($canManageStaff)
            <x-pos.button wire:click="openCreate">
                + Add Staff Member
            </x-pos.button>
        @endif
    </div>

    @if ($flashMessage)
        <x-pos.alert tone="success">{{ $flashMessage }}</x-pos.alert>
    @endif

    @if ($errorBanner)
        <x-pos.alert tone="danger">{{ $errorBanner }}</x-pos.alert>
    @endif

    <x-pos.card>
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <x-pos.input
                    name="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search staff by name or email..."
                />
            </div>
            <div>
                <x-pos.select name="roleFilter" wire:model.live="roleFilter">
                    <option value="">All roles</option>
                    @foreach ($allRoles as $roleOption)
                        <option value="{{ $roleOption->value }}" wire:key="role-filter-{{ $roleOption->value }}">
                            {{ $roleOption->label() }}
                        </option>
                    @endforeach
                </x-pos.select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">Staff Member</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Assigned Stores</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($staffMembers as $member)
                        <tr wire:key="staff-row-{{ $member->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $member->name }}</div>
                                <div class="text-xs text-slate-500">{{ $member->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-pos.badge tone="indigo">{{ $member->primaryRoleName() ?? 'Unassigned' }}</x-pos.badge>
                            </td>
                            <td class="px-4 py-3">
                                @if ($member->isOwner())
                                    <span class="text-xs font-medium text-slate-500">All stores (Owner)</span>
                                @elseif ($member->stores->isEmpty())
                                    <span class="text-xs text-amber-700">No stores assigned</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($member->stores as $store)
                                            <x-pos.badge wire:key="staff-store-{{ $member->id }}-{{ $store->id }}" tone="slate">
                                                {{ $store->code }}
                                            </x-pos.badge>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-pos.badge :tone="$member->is_active ? 'emerald' : 'rose'">
                                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                                </x-pos.badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $member)
                                    <div class="inline-flex items-center gap-2">
                                        <x-pos.button size="sm" variant="secondary" wire:click="openEdit({{ $member->id }})">
                                            Edit
                                        </x-pos.button>
                                        <x-pos.button
                                            size="sm"
                                            :variant="$member->is_active ? 'danger' : 'success'"
                                            wire:click="toggleStatus({{ $member->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-pos.button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                No staff members found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $staffMembers->links() }}
        </div>
    </x-pos.card>

    <x-pos.modal :show="$showModal" :title="$editingUserId ? 'Edit Staff Member' : 'Create Staff Member'">
        <form wire:submit="save" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-pos.input label="Full Name" name="name" wire:model="name" required />
                <x-pos.input label="Email Address" name="email" type="email" wire:model="email" required />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-pos.input
                    :label="$editingUserId ? 'New Password (optional)' : 'Password'"
                    name="password"
                    type="password"
                    wire:model="password"
                    :required="! $editingUserId"
                />
                <x-pos.select label="Role" name="role" wire:model="role" required>
                    @foreach ($assignableRoles as $assignableRole)
                        <option value="{{ $assignableRole->value }}" wire:key="assign-role-{{ $assignableRole->value }}">
                            {{ $assignableRole->label() }}
                        </option>
                    @endforeach
                </x-pos.select>
            </div>

            <div class="space-y-2">
                <span class="block text-sm font-medium text-slate-700">Assigned Stores</span>
                <div class="grid max-h-40 gap-2 overflow-y-auto rounded-lg border border-slate-200 p-3 sm:grid-cols-2">
                    @forelse ($assignableStores as $store)
                        <label wire:key="assign-store-{{ $store->id }}" class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                value="{{ $store->id }}"
                                wire:model="selectedStoreIds"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <span>{{ $store->name }} ({{ $store->code }})</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">No stores available to assign.</p>
                    @endforelse
                </div>
                @error('selectedStoreIds')
                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Account is active</span>
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <x-pos.button type="button" variant="secondary" wire:click="closeModal">Cancel</x-pos.button>
                <x-pos.button type="submit" wire:loading.attr="disabled">Save Staff Member</x-pos.button>
            </div>
        </form>
    </x-pos.modal>
</div>
