<?php

namespace Cachet\Plugins\Auth;

use Cachet\Plugins\PluginRecovery;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Exposed;

final class LocalLogin extends Login
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        // Filament returns no response while a challenge is pending.
        $response = parent::authenticate();
        if ($response !== null && ($user = Filament::auth()->user())) {
            app(PluginRecovery::class)->record($user);
        }

        return $response;
    }
}
