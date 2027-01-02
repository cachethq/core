<?php

namespace Cachet\Plugins;

use Cachet\Cachet;
use Cachet\Concerns\CachetUser;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

/** Only a completed credential login proves the administrator can sign in without a plugin. */
final class PluginRecovery
{
    public function record(Authenticatable $user): void
    {
        if (! $this->admin($user)) {
            return;
        }

        rescue(fn () => Cache::put('cachet:plugins:recovery', [
            $user->getAuthIdentifier(), $this->fingerprint($user),
        ], now()->addMinutes(15)));
    }

    public function available(): bool
    {
        $proof = Cache::get('cachet:plugins:recovery');
        if (! $proof) {
            return false;
        }

        $user = Cachet::userModel()->newQuery()->useWritePdo()->find($proof[0]);

        return $user instanceof Authenticatable && $this->admin($user) && hash_equals($proof[1], $this->fingerprint($user));
    }

    private function admin(Authenticatable $user): bool
    {
        return $user instanceof CachetUser && $user->isAdmin() && filled($user->getAuthPassword())
            && $user instanceof FilamentUser && $user->canAccessPanel(Filament::getPanel('cachet'));
    }

    private function fingerprint(Authenticatable $user): string
    {
        return hash_hmac('sha256', $user->getAuthIdentifier().':'.$user->getAuthPassword(), config('app.key'));
    }
}
