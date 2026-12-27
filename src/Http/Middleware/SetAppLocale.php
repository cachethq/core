<?php

namespace Cachet\Http\Middleware;

use Cachet\Models\User;
use Closure;
use Illuminate\Http\Request;

class SetAppLocale
{
    public function handle(Request $request, Closure $next)
    {
        /** @var ?User */
        $user = $request->user();

        if ($user) {
            // Symfony returns the first entry when no language matches. Reserve it for the instance default.
            $locale = $user->preferredLocale() ?? $request->getPreferredLanguage([
                '', ...array_keys(config('cachet.supported_locales')),
            ]);

            if (! $locale) {
                return app(SetStatusPageLocale::class)->handle($request, $next);
            }

            app()->setLocale($locale);
        }

        return $next($request);
    }
}
