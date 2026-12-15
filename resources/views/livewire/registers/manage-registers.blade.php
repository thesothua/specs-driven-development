<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Billing Registers</h1>
            <p class="mt-1 text-sm text-slate-500">Configure checkout registers scoped per store.</p>
        </div>

        @if ($canManageRegisters)
            <x-pos.button wire:click="openCreate">
                + Add Register
            </x-pos.button>
        @endif
    </div>

    @if ($flashMessage)
        <x-pos.alert tone="success">{{ $flashMessage }}</x-pos.alert>
    @endif

    <x-pos.card>
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <x-pos.input
                    name="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search registers by name or code..."
                />
            </div>
            <div>
                <x-pos.select name="storeFilter" wire:model.live="storeFilter">
                    <option value="">All accessible stores</option>
                    @foreach ($accessibleStores as $store)
                        <option value="{{ $store->id }}" wire:key="reg-filter-{{ $store->id }}">
                            {{ $store->name }} ({{ $store->code }})
                        </option>
                    @endforeach
                </x-pos.select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">Register</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Store</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($registers as $register)
                        <tr wire:key="register-row-{{ $register->id }}">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $register->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ $register->code }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $register->store?->name }} ({{ $register->store?->code }})</td>
                            <td class="px-4 py-3">
                                <x-pos.badge :tone="$register->is_active ? 'emerald' : 'rose'">
                                    {{ $register->is_active ? 'Active' : 'Inactive' }}
                                </x-pos.badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $register)
                                    <div class="inline-flex items-center gap-2">
                                        <x-pos.button size="sm" variant="secondary" wire:click="openEdit({{ $register->id }})">
                                            Edit
                                        </x-pos.button>
                                        <x-pos.button
                                            size="sm"
                                            :variant="$register->is_active ? 'danger' : 'success'"
                                            wire:click="toggleStatus({{ $register->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            {{ $register->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-pos.button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                No registers found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $registers->links() }}
        </div>
    </x-pos.card>

    <x-pos.modal :show="$showModal" :title="$editingRegisterId ? 'Edit Register' : 'Create Register'">
        <form wire:submit="save" class="space-y-4">
            @if (! $editingRegisterId)
                <x-pos.select label="Store" name="formStoreId" wire:model="formStoreId" required>
                    <option value="">Select store...</option>
                    @foreach ($accessibleStores as $store)
                        @if ($store->is_active)
                            <option value="{{ $store->id }}" wire:key="form-store-{{ $store->id }}">
                                {{ $store->name }} ({{ $store->code }})
                            </option>
                        @endif
                    @endforeach
                </x-pos.select>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-pos.input label="Register Name" name="name" wire:model="name" required placeholder="Counter 1" />
                <x-pos.input label="Register Code" name="code" wire:model="code" required placeholder="REG-01" />
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Register is active</span>
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <x-pos.button type="button" variant="secondary" wire:click="closeModal">Cancel</x-pos.button>
                <x-pos.button type="submit" wire:loading.attr="disabled">Save Register</x-pos.button>
            </div>
        </form>
    </x-pos.modal>
</div>
