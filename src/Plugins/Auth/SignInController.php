<?php

declare(strict_types=1);

namespace Cachet\Plugins\Auth;

use Cachet\Plugin\Auth\Interaction;
use Cachet\Plugin\Auth\VerifiedIdentity;
use Cachet\Plugin\AuthenticationPlugin;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SignInController
{
    public function __construct(private PluginSession $session) {}

    public function start(Request $request, string $plugin, string $connection): RedirectResponse|LoginResponse
    {
        abort_unless(Filament::auth()->guest(), 403);
        $selected = $this->session->connection($plugin, $connection);
        abort_if($selected === null, 404);
        [$instance, $method, $activation] = $selected;
        session()->forget([PluginSession::CALLBACK, PluginSession::CHALLENGE]);
        $identity = compact('plugin', 'connection', 'activation');

        if ($method->interaction === Interaction::Redirect) {
            $this->session->begin(PluginSession::CALLBACK, $identity);
            $callback = Filament::getCurrentOrDefaultPanel()->route('auth.plugins.callback', compact('plugin', 'connection'));
            $url = rescue(fn () => app($method->handler)->start($connection, $callback), report: false);
            if (! $url || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                session()->forget(PluginSession::CALLBACK);

                return $this->failed();
            }

            return redirect()->away($url);
        }

        $username = $request->post('username');
        $password = $request->post('password');
        if (! is_string($username) || blank($username) || ! is_string($password) || blank($password)) {
            return $this->failed();
        }

        $verified = rescue(fn () => app($method->handler)->authenticate($connection, $username, $password), report: false);

        return $this->finish($instance, $identity, $verified);
    }

    /**
     * Core claims a pending browser session once, keeping the registered redirect URI or ACS stable.
     * Redirect handlers must verify protocol state, PKCE or RelayState and reject replayed proofs.
     */
    public function callback(Request $request, string $plugin, string $connection): RedirectResponse|LoginResponse
    {
        // StartSession records GET URLs, including any provider authorization code.
        $request->server->remove('QUERY_STRING');
        $identity = $this->session->pending(PluginSession::CALLBACK, consume: true);
        abort_unless($identity['plugin'] === $plugin && $identity['connection'] === $connection, 403);

        $selected = $this->session->connection($plugin, $connection);
        abort_if($selected === null, 403);
        [$instance, $method, $activation] = $selected;
        abort_unless($method->interaction === Interaction::Redirect && $activation === $identity['activation'], 403);
        abort_unless($method->callbackMethod === $request->getRealMethod() && $request->isMethod($method->callbackMethod), 405);

        $parameters = $request->isMethod('GET') ? $request->query() : $request->post();
        foreach ($parameters as $key => $value) {
            if (! is_string($key) || ! is_string($value)) {
                return $this->failed();
            }
        }

        $verified = rescue(fn () => app($method->handler)->callback($connection, $parameters), report: false);

        return $this->finish($instance, $identity, $verified);
    }

    private function finish(AuthenticationPlugin $instance, array $identity, ?VerifiedIdentity $verified): RedirectResponse|LoginResponse
    {
        if ($verified?->connection !== $identity['connection']) {
            return $this->failed();
        }

        $link = rescue(fn () => $instance->links()->resolve($verified), report: false);
        if (! $link) {
            return $this->failed();
        }

        $identity += ['link' => $link->id, 'user' => $link->userId];
        $user = $this->session->user($identity);
        if (! $user) {
            return $this->failed();
        }

        $challenge = MultiFactorChallenge::make();
        if ($provider = $challenge->getFirstEnabledProvider($user)) {
            $challenge->beforeChallenge($user, $provider);
            $this->session->begin(PluginSession::CHALLENGE, $identity);

            return redirect()->to(Filament::getCurrentOrDefaultPanel()->route('auth.plugins.challenge'));
        }

        return $this->session->login($identity, $user);
    }

    private function failed(): RedirectResponse
    {
        return redirect()->to(Filament::getLoginUrl())->with('plugin-auth-error', true);
    }
}
