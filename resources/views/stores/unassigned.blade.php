<x-layouts::guest title="No Assigned Store">
    <x-pos.card title="No Active Store Assigned" subtitle="Your account does not currently have access to an active store.">
        <div class="space-y-4">
            <x-pos.alert tone="warning">
                You cannot open the POS workspace because no active store is assigned to your account. Please ask an Owner or Store Manager to assign you to an active store.
            </x-pos.alert>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-pos.button type="submit" variant="secondary" class="w-full">
                    Sign Out
                </x-pos.button>
            </form>
        </div>
    </x-pos.card>
</x-layouts::guest>
