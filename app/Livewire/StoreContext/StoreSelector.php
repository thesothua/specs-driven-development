<?php

declare(strict_types=1);

namespace App\Livewire\StoreContext;

use App\Models\Store;
use App\Models\User;
use App\Services\StoreContext\ActiveStoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class StoreSelector extends Component
{
    public function mount(ActiveStoreContext $activeStoreContext): mixed
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return $this->redirectRoute('login');
        }

        $stores = $user->accessibleActiveStores();

        if ($stores->isEmpty()) {
            if ($user->isOwner()) {
                return $this->redirectRoute('stores.index');
            }

            return $this->redirectRoute('stores.unassigned');
        }

        if ($stores->count() === 1) {
            $activeStoreContext->resolveAfterLogin($user);

            return $this->redirectRoute('dashboard');
        }

        return null;
    }

    public function selectStore(int $storeId, ActiveStoreContext $activeStoreContext): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $store = Store::query()->findOrFail($storeId);

        $activeStoreContext->switchTo($user, $store);

        $this->redirectRoute('dashboard');
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();

        return view('livewire.store-context.store-selector', [
            'stores' => $user?->accessibleActiveStores() ?? collect(),
        ]);
    }
}
