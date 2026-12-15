@props([
    'tone' => 'info',
])

@php
    $classes = match ($tone) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
        default => 'border-indigo-200 bg-indigo-50 text-indigo-800',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg border px-4 py-3 text-sm font-medium {$classes}"]) }} role="alert">
    {{ $slot }}
</div>
