@props([
    'label' => null,
    'name' => null,
    'error' => null,
])

@php
    $errorKey = $error ?? $name;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="block text-sm font-medium text-slate-700">
            {{ $label }}
        </label>
    @endif

    <select
        @if ($name) id="{{ $name }}" name="{{ $name }}" @endif
        {{ $attributes->merge(['class' => 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-2xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none']) }}
    >
        {{ $slot }}
    </select>

    @if ($errorKey)
        @error($errorKey)
            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    @endif
</div>
