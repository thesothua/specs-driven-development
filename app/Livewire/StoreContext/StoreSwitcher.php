<?php

declare(strict_types=1);

namespace App\Livewire\StoreContext;

use App\Models\Store;
use App\Models\User;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class StoreSwitcher extends Component
{
    public ?int $selectedStoreId = null;

    public function mount(ActiveStoreContext $activeStoreContext): void
    {
        $this->selectedStoreId = $activeStoreContext->current()?->id;
    }

    public function switchStore(int $storeId, ActiveStoreContext $activeStoreContext): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $store = Store::query()->findOrFail($storeId);

        $activeStoreContext->switchTo($user, $store);

        $this->selectedStoreId = $store->id;

        $this->redirectRoute('dashboard');
    }

    public function render(ActiveStoreContext $activeStoreContext): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $stores = $user?->accessibleActiveStores() ?? collect();
        $this->selectedStoreId = $activeStoreContext->current($user)?->id;

        return view('livewire.store-context.store-switcher', [
            'stores' => $stores,
        ]);
    }
}
