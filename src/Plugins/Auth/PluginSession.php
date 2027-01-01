<?php

declare(strict_types=1);

namespace Cachet\Plugins\Auth;

use Cachet\Plugin\Auth\Method;
use Cachet\Plugin\AuthenticationPlugin;
use Cachet\Plugin\Capability;
use Cachet\Plugin\Definitions;
use Cachet\Plugin\PluginState;
use Cachet\Plugins\PluginManager;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class PluginSession
{
    public const string ACTIVE = 'cachet.plugin-auth.active';

    public const string CALLBACK = 'cachet.plugin-auth.callback';

    public const string CHALLENGE = 'cachet.plugin-auth.challenge';

    private const int LIFETIME = 300;

    public function __construct(private PluginManager $manager, private PluginState $state) {}

    /** @return array{AuthenticationPlugin, Method, string}|null */
    public function connection(string $plugin, string $connection): ?array
    {
        return rescue(function () use ($plugin, $connection): ?array {
            $instance = $this->manager->active(Capability::Authentication)[$plugin] ?? null;
            if (! $instance instanceof AuthenticationPlugin) {
                return null;
            }

            $method = Definitions::authentication([$instance])[$plugin][$connection] ?? null;
            $activation = $this->state->activationId($plugin, Capability::Authentication);

            return $method && filled($activation) ? [$instance, $method, $activation] : null;
        }, report: false);
    }

    public function user(array $identity): ?Authenticatable
    {
        return rescue(function () use ($identity): ?Authenticatable {
            $selected = $this->connection($identity['plugin'], $identity['connection']);
            if (! $selected || $selected[2] !== $identity['activation']) {
                return null;
            }

            $link = $selected[0]->links()->find($identity['connection'], $identity['link']);
            if ($link?->id !== $identity['link'] || $link->userId !== $identity['user']) {
                return null;
            }

            /** @var SessionGuard $guard */
            $guard = Filament::auth();
            $user = $guard->getProvider()->retrieveById($link->userId);

            return $user instanceof FilamentUser && (string) $user->getAuthIdentifier() === $link->userId
                && $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ? $user : null;
        }, report: false);
    }

    public function begin(string $key, array $identity): void
    {
        $nonce = Str::random(48);
        session()->put($key, ['nonce' => $nonce, 'expires' => now()->timestamp + self::LIFETIME, 'identity' => $identity]);
    }

    public function pending(string $key, ?string $nonce = null, bool $consume = false): array
    {
        $pending = session($key);
        abort_unless(Filament::auth()->guest() && $pending && now()->timestamp < $pending['expires'], 403);
        if ($key === self::CHALLENGE) {
            abort_unless(hash_equals($pending['nonce'], (string) $nonce), 403);
        }

        if ($consume) {
            // Concurrent requests can read the same session before either response is saved.
            abort_unless(Cache::add('cachet:plugin-auth:used:'.$pending['nonce'], true, self::LIFETIME), 403);
            session()->forget($key);
        }

        return $pending['identity'];
    }

    public function login(array $identity, Authenticatable $user): LoginResponse
    {
        session()->forget([self::CALLBACK, self::CHALLENGE]);
        session()->put(self::ACTIVE, $identity);
        Filament::auth()->login($user);
        session()->regenerate();

        return app(LoginResponse::class);
    }
}
