<?php

declare(strict_types=1);

namespace Cachet\Plugins\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Auth\Authenticatable;

final class Challenge extends Login
{
    #[Unexposed]
    public function mount(): void
    {
        // Bind the inherited locked property to this attempt, not a browser-supplied account.
        $this->userUndertakingMultiFactorAuthentication = session(PluginSession::CHALLENGE.'.nonce');
        $this->multiFactorChallengeForm->fill();
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getMultiFactorChallengeFormContentComponent()]);
    }

    protected function getUserUndertakingMultiFactorAuthentication(): Authenticatable
    {
        $session = app(PluginSession::class);
        $identity = $session->pending(PluginSession::CHALLENGE, (string) $this->userUndertakingMultiFactorAuthentication);
        $user = $session->user($identity);
        // An empty challenge schema would otherwise validate without checking a code.
        abort_unless($user && $this->getMultiFactorChallenge()->hasEnabledProviders($user), 403);

        return $user;
    }

    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $user = $this->getUserUndertakingMultiFactorAuthentication();
        if ($this->isMultiFactorChallengeRateLimited($user)) {
            return null;
        }

        $this->cacheSchema('multiFactorChallengeForm', null);
        $this->multiFactorChallengeForm->validate();

        $user = $this->getUserUndertakingMultiFactorAuthentication();
        $session = app(PluginSession::class);
        $identity = $session->pending(PluginSession::CHALLENGE, (string) $this->userUndertakingMultiFactorAuthentication, consume: true);

        return $session->login($identity, $user);
    }
}
