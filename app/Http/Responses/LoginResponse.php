<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $home = $request->user()?->is_admin
            ? route('admin.dashboard', absolute: false)
            : route('home', absolute: false);

        return $request->wantsJson()
            ? response()->json(['two_factor' => false, 'redirect' => $home])
            : redirect()->intended($home);
    }
}
