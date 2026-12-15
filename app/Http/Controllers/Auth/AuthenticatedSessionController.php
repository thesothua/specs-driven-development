<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateStaffAction;
use App\Actions\Auth\LogoutStaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthenticateStaffAction $authenticateStaff): RedirectResponse
    {
        $activeStore = $authenticateStaff->execute(
            request: $request,
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
        );

        if ($activeStore === null) {
            $user = $request->user();

            if ($user !== null && $user->accessibleActiveStores()->isNotEmpty()) {
                return redirect()->route('stores.select');
            }

            if ($user !== null && $user->isOwner()) {
                return redirect()->route('stores.index');
            }

            return redirect()->route('stores.unassigned');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, LogoutStaffAction $logoutStaff): RedirectResponse
    {
        $logoutStaff->execute($request);

        return redirect()->route('login');
    }
}
