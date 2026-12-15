<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Stores</h1>
            <p class="mt-1 text-sm text-slate-500">Manage physical retail locations within this business.</p>
        </div>

        @if ($canManageStores)
            <x-pos.button wire:click="openCreate">
                + Add Store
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
                    placeholder="Search stores by name or code..."
                />
            </div>
            <div>
                <x-pos.select name="statusFilter" wire:model.live="statusFilter">
                    <option value="all">All statuses</option>
                    <option value="active">Active only</option>
                    <option value="inactive">Inactive only</option>
                </x-pos.select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">Store</th>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Timezone</th>
                        <th class="px-4 py-3">Registers</th>
                        <th class="px-4 py-3">Staff</th>
                        <th class="px-4 py-3">Status</th>
                        @if ($canManageStores)
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($stores as $store)
                        <tr wire:key="store-row-{{ $store->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $store->name }}</div>
                                @if ($store->phone || $store->address)
                                    <div class="text-xs text-slate-500">{{ $store->phone ?? $store->address }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ $store->code }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $store->timezone }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $store->registers_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $store->users_count }}</td>
                            <td class="px-4 py-3">
                                <x-pos.badge :tone="$store->is_active ? 'emerald' : 'rose'">
                                    {{ $store->is_active ? 'Active' : 'Inactive' }}
                                </x-pos.badge>
                            </td>
                            @if ($canManageStores)
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <x-pos.button size="sm" variant="secondary" wire:click="openEdit({{ $store->id }})">
                                            Edit
                                        </x-pos.button>
                                        <x-pos.button
                                            size="sm"
                                            :variant="$store->is_active ? 'danger' : 'success'"
                                            wire:click="toggleStatus({{ $store->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            {{ $store->is_active ? 'Deactivate' : 'Activate' }}
                                        </x-pos.button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageStores ? 7 : 6 }}" class="px-4 py-8 text-center text-slate-500">
                                No stores found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $stores->links() }}
        </div>
    </x-pos.card>

    <x-pos.modal :show="$showModal" :title="$editingStoreId ? 'Edit Store' : 'Create Store'">
        <form wire:submit="save" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-pos.input label="Store Name" name="name" wire:model="name" required />
                <x-pos.input label="Store Code" name="code" wire:model="code" required placeholder="MAIN" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-pos.input label="Phone" name="phone" wire:model="phone" />
                <x-pos.input label="Timezone" name="timezone" wire:model="timezone" required placeholder="UTC" />
            </div>

            <x-pos.input label="Address" name="address" wire:model="address" />

            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Store is active for operations</span>
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <x-pos.button type="button" variant="secondary" wire:click="closeModal">Cancel</x-pos.button>
                <x-pos.button type="submit" wire:loading.attr="disabled">Save Store</x-pos.button>
            </div>
        </form>
    </x-pos.modal>
</div>
