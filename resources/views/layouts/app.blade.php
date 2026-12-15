@props(['title' => 'Workspace'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ config('app.name', 'Retail POS') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-900 antialiased" x-data="{ mobileNavOpen: false }">
        <div class="flex min-h-screen flex-col lg:flex-row">
            <aside
                class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 border-r border-slate-200 bg-slate-950 text-slate-100 transition-transform lg:static lg:translate-x-0"
                :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            >
                <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight text-white">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">POS</span>
                        <span>Retail POS</span>
                    </a>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden"
                        @click="mobileNavOpen = false"
                        aria-label="Close navigation"
                    >
                        ✕
                    </button>
                </div>

                <nav class="flex flex-col gap-1 p-4 text-sm font-medium" aria-label="Main navigation">
                    <a
                        href="{{ route('dashboard') }}"
                        class="rounded-lg px-3 py-2.5 transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        Workspace
                    </a>

                    @can('viewAny', \App\Models\Store::class)
                        <a
                            href="{{ route('stores.index') }}"
                            class="rounded-lg px-3 py-2.5 transition {{ request()->routeIs('stores.index') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            Stores
                        </a>
                    @endcan

                    @can('viewAny', \App\Models\Register::class)
                        <a
                            href="{{ route('registers.index') }}"
                            class="rounded-lg px-3 py-2.5 transition {{ request()->routeIs('registers.index') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            Billing Registers
                        </a>
                    @endcan

                    @can('viewAny', \App\Models\User::class)
                        <a
                            href="{{ route('staff.index') }}"
                            class="rounded-lg px-3 py-2.5 transition {{ request()->routeIs('staff.index') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            Staff &amp; Access
                        </a>
                    @endcan

                    @can('viewAny', \App\Models\AuditLog::class)
                        <a
                            href="{{ route('audit-logs.index') }}"
                            class="rounded-lg px-3 py-2.5 transition {{ request()->routeIs('audit-logs.index') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                        >
                            Audit Logs
                        </a>
                    @endcan
                </nav>
            </aside>

            <div
                x-show="mobileNavOpen"
                @click="mobileNavOpen = false"
                class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden"
                style="display: none;"
            ></div>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 flex min-h-16 flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 lg:hidden"
                            @click="mobileNavOpen = true"
                            aria-label="Open navigation"
                        >
                            Menu
                        </button>

                        @if ($activeStore)
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium tracking-wide text-slate-500 uppercase">Active Store</span>
                                <x-pos.badge tone="indigo">{{ $activeStore->name }} ({{ $activeStore->code }})</x-pos.badge>
                            </div>
                        @else
                            <x-pos.badge tone="amber">No Active Store Selected</x-pos.badge>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @auth
                            <livewire:store-context.store-switcher />

                            <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm">
                                <span class="font-medium text-slate-800">{{ $currentUser?->name }}</span>
                                @if ($currentUserRole)
                                    <x-pos.badge tone="slate">{{ $currentUserRole }}</x-pos.badge>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-pos.button type="submit" variant="secondary" size="sm">
                                    Sign Out
                                </x-pos.button>
                            </form>
                        @endauth
                    </div>
                </header>

                <main class="flex-1 p-4 sm:p-6">
                    @if (session('status'))
                        <div class="mb-4">
                            <x-pos.alert tone="info">{{ session('status') }}</x-pos.alert>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
