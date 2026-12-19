<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Filament\Pages\TwoFactorSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'requiresTwoFactor')) {
            return $next($request);
        }

        if (! $user->requiresTwoFactor()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName() ?? '';
        $allowedRoutes = [
            'filament.admin.auth.logout',
            TwoFactorSettings::getRouteName(),
        ];

        if (in_array($routeName, $allowedRoutes, true)) {
            return $next($request);
        }

        if (! $user->hasConfirmedTwoFactor() || ! $request->session()->get('two_factor_verified', false)) {
            return redirect()->to(TwoFactorSettings::getUrl());
        }

        return $next($request);
    }
}
