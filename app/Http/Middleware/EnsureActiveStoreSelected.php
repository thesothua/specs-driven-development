<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\StoreContext\ActiveStoreContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveStoreSelected
{
    public function __construct(
        private readonly ActiveStoreContext $activeStoreContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $activeStore = $this->activeStoreContext->current($user);

        if ($activeStore !== null) {
            return $next($request);
        }

        $accessibleStores = $user->accessibleActiveStores();

        if ($accessibleStores->isNotEmpty()) {
            return redirect()->route('stores.select');
        }

        if ($user->isOwner()) {
            return redirect()
                ->route('stores.index')
                ->with('status', 'Create and activate your first store to open the POS workspace.');
        }

        return redirect()->route('stores.unassigned');
    }
}
