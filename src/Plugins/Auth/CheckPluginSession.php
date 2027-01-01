<?php

declare(strict_types=1);

namespace Cachet\Plugins\Auth;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CheckPluginSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $identity = $request->session()->get(PluginSession::ACTIVE);
        if ($identity === null) {
            return $next($request);
        }

        $guard = Filament::auth();
        if ((string) $guard->id() !== $identity['user'] || ! app(PluginSession::class)->user($identity)) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getLoginUrl());
        }

        return $next($request);
    }
}
