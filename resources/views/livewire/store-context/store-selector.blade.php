<div class="space-y-4">
    <x-pos.card title="Select Active Store" subtitle="Choose which store you are working in for this session.">
        <div class="space-y-3">
            @foreach ($stores as $store)
                <button
                    type="button"
                    wire:key="select-store-{{ $store->id }}"
                    wire:click="selectStore({{ $store->id }})"
                    wire:loading.attr="disabled"
                    class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-indigo-400 hover:bg-indigo-50/40"
                >
                    <div>
                        <p class="font-semibold text-slate-900">{{ $store->name }}</p>
                        <p class="text-xs text-slate-500">Code: {{ $store->code }} · {{ $store->timezone }}</p>
                    </div>
                    <span class="text-sm font-medium text-indigo-600">Enter →</span>
                </button>
            @endforeach
        </div>

        <div class="mt-5 border-t border-slate-200 pt-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-pos.button type="submit" variant="secondary" class="w-full">
                    Sign Out
                </x-pos.button>
            </form>
        </div>
    </x-pos.card>
</div>
