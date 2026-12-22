<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        // Pure API clients ask for JSON. Inertia pages don't, but Fortify expects this branch to exist.
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        // Where to go when there is no "intended" page: admins to the admin dashboard, customers to the configured home ('/' in config/fortify.php).
        $fallback = $request->user()->is_admin
            ? route('admin.dashboard')
            : Fortify::redirects('login');

        // intended() first looks for the page the person was trying to open before being sent to the login screen (checkout, an admin page...). Only if there is none does it use the fallback.
        return redirect()->intended($fallback);
    }
}
