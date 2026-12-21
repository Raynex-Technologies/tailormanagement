<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class StorefrontLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        if (! $request->user()?->hasRole('customer')) {
            return redirect()->intended(config('fortify.home'));
        }

        if (! module_enabled('storefront')) {
            $request->session()->forget('url.intended');

            return redirect()->route(module_enabled('bookings') ? 'booking.public' : 'profile.edit');
        }

        return redirect()->intended(route('storefront.account.dashboard'));
    }
}
