<div>
    @if ($stores->count() > 1)
        <div class="flex items-center gap-2">
            <label for="active-store-switcher" class="sr-only">Switch Active Store</label>
            <select
                id="active-store-switcher"
                wire:change="switchStore($event.target.value)"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
            >
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" wire:key="switcher-{{ $store->id }}" @selected($store->id === $selectedStoreId)>
                        {{ $store->name }} ({{ $store->code }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif
</div>
