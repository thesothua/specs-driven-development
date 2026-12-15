<x-layouts::guest title="Staff Sign In">
    <x-pos.card title="Staff Sign In" subtitle="Sign in with your assigned POS credentials.">
        @if ($errors->any())
            <div class="mb-4">
                <x-pos.alert tone="danger">
                    {{ $errors->first() }}
                </x-pos.alert>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <x-pos.input
                label="Email Address"
                name="email"
                type="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="cashier@store.local"
            />

            <x-pos.input
                label="Password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
            />

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    >
                    <span>Keep me signed in</span>
                </label>
            </div>

            <x-pos.button type="submit" class="w-full" size="lg">
                Sign In
            </x-pos.button>
        </form>
    </x-pos.card>
</x-layouts::guest>
