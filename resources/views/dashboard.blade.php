<x-layouts::app title="POS Workspace">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">{{ $activeStore->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Store Code: <span class="font-medium text-slate-700">{{ $activeStore->code }}</span>
                    @if ($activeStore->timezone)
                        · Timezone: {{ $activeStore->timezone }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('viewAny', \App\Models\Register::class)
                    <a
                        href="{{ route('registers.index') }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        View Registers
                    </a>
                @endcan
                @can('viewAny', \App\Models\User::class)
                    <a
                        href="{{ route('staff.index') }}"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Manage Staff
                    </a>
                @endcan
            </div>
        </div>

        <x-pos.card title="Active Billing Registers" subtitle="Registers configured for this store.">
            @if ($activeRegisters->isEmpty())
                <p class="text-sm text-slate-500">No active billing registers configured for this store yet.</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($activeRegisters as $register)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-semibold text-slate-900">{{ $register->name }}</h3>
                                <x-pos.badge tone="emerald">Active</x-pos.badge>
                            </div>
                            <p class="mt-1 text-xs font-medium text-slate-500">Code: {{ $register->code }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-pos.card>
    </div>
</x-layouts::app>
