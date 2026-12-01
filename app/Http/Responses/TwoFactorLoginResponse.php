<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $home = $request->user()?->is_admin
            ? route('admin.dashboard', absolute: false)
            : route('home', absolute: false);

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $home], 204)
            : redirect()->intended($home);
    }
}
