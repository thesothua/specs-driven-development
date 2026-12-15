@props([
    'show' => false,
    'title' => '',
    'closeAction' => 'closeModal',
])

@if ($show)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-xl rounded-xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                <button
                    type="button"
                    wire:click="{{ $closeAction }}"
                    class="rounded-md px-2 py-1 text-sm text-slate-500 hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Close modal"
                >
                    ✕
                </button>
            </div>
            <div class="p-5">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
