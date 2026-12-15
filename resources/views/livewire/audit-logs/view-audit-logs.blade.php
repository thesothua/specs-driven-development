<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Audit Logs</h1>
        <p class="mt-1 text-sm text-slate-500">Immutable security, store, register, and staff activity trail.</p>
    </div>

    <x-pos.card>
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <x-pos.input
                name="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search actor or action..."
            />

            <x-pos.select name="actionFilter" wire:model.live="actionFilter">
                <option value="">All actions</option>
                @foreach ($actions as $actionOption)
                    <option value="{{ $actionOption->value }}" wire:key="audit-action-{{ $actionOption->value }}">
                        {{ $actionOption->label() }}
                    </option>
                @endforeach
            </x-pos.select>

            <x-pos.select name="storeFilter" wire:model.live="storeFilter">
                <option value="">All accessible stores</option>
                @foreach ($filterableStores as $store)
                    <option value="{{ $store->id }}" wire:key="audit-store-{{ $store->id }}">
                        {{ $store->name }} ({{ $store->code }})
                    </option>
                @endforeach
            </x-pos.select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">Timestamp</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Store</th>
                        <th class="px-4 py-3">Target</th>
                        <th class="px-4 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($auditLogs as $log)
                        <tr wire:key="audit-row-{{ $log->id }}">
                            <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                {{ $log->created_at?->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="px-4 py-3">
                                <x-pos.badge tone="slate">{{ $log->action?->label() ?? $log->getRawOriginal('action') }}</x-pos.badge>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $log->actor?->name ?? 'Anonymous / System' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $log->store ? "{$log->store->name} ({$log->store->code})" : 'Global' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">
                                @if ($log->auditable_type)
                                    {{ class_basename($log->auditable_type) }}#{{ $log->auditable_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">
                                @if ($log->new_values)
                                    {{ json_encode($log->new_values, JSON_UNESCAPED_SLASHES) }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                No audit logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $auditLogs->links() }}
        </div>
    </x-pos.card>
</div>
