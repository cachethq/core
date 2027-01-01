<?php

declare(strict_types=1);

use Cachet\Plugin\Auth\IdentityLink;
use Cachet\Plugin\Capability;
use Cachet\Plugin\HasSettings;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;
use Cachet\Plugins\Auth\Challenge;
use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Tests\Fixtures\SignInPlugin;
use Dom\HTMLDocument;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\UserProvider;
use Workbench\App\User;

use function Pest\Livewire\livewire;

final class StaffSettings implements HasSettings
{
    public function id(): string
    {
        return 'staff';
    }

    public function settings(): Form
    {
        return new Form('directory', 'save', 'Save', [
            Field::secret('bind', 'Bind password'),
            Field::text('directory', 'Directory'),
        ], defaults: ['directory' => config('staff.directory', 'primary')]);
    }
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('cachet'));
    $this->user = User::factory()->create();
    $this->plugin = new SignInPlugin;
    $this->plugin->link = new IdentityLink('opaque:1', (string) $this->user->id);
    app()->instance(SignInPlugin::class, $this->plugin);
    config(['cachet.plugins' => ['staff' => ['authentication' => SignInPlugin::class]]]);
    $this->directory = route('filament.cachet.auth.plugins.start', ['staff', 'directory']);
    $this->credentials = ['username' => 'linked', 'password' => 'valid'];
});

it('keeps local login and only shows enabled methods with escaped labels', function () {
    $this->get(Filament::getLoginUrl())->assertOk()->assertDontSee('Staff <directory>');
    $this->post($this->directory, $this->credentials)->assertNotFound();

    app(PluginManager::class)->enable('staff', 'test');
    $response = $this->get(Filament::getLoginUrl())->assertOk()->assertSee('Staff <directory>')->assertSee('Office')->assertSee('data.email');
    $html = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
    foreach (['directory', 'office', 'partners'] as $method) {
        $action = route('filament.cachet.auth.plugins.start', ['staff', $method]);
        $form = $html->querySelector('form[action="'.$action.'"]');
        expect($form)->not->toBeNull()
            ->and($form->getAttribute('method'))->toBe('POST')
            ->and($form->hasAttribute('wire:submit'))->toBeFalse()
            ->and($form->querySelector('input[name="_token"]'))->not->toBeNull()
            ->and($form->querySelector('button[type="submit"]'))->not->toBeNull();
    }
    expect($html->querySelector('form[action="'.$this->directory.'"] input[name="password"]'))->not->toBeNull();
});

it('protects active sign-in settings and revokes only the old sign-in context', function (bool $pending) {
    config(['cachet.plugins.staff.settings' => StaffSettings::class, 'cachet.plugins.staff.operations' => true]);
    $settings = app(PluginRegistry::class)->config('staff');
    $settings->set('bind', 'initial');
    $manager = app(PluginManager::class);
    $manager->enable('staff', 'cli');
    $operations = $manager->activationId('staff', Capability::Operations);
    $settings->set('bind', 'initial');
    expect(fn () => $settings->set('bind', 'changed'))->toThrow(PluginException::class, 'settings_recovery')
        ->and($settings->get('bind'))->toBe('initial');
    $this->assertDatabaseCount('plugin_events', 2);

    $admin = User::factory()->create(['is_admin' => true]);
    livewire(Filament::getPanel('cachet')->getLoginRouteAction())->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')->assertRedirect();
    Filament::auth()->logout();
    if ($pending) {
        $this->post(route('filament.cachet.auth.plugins.start', ['staff', 'office']))->assertRedirect();
    } else {
        $this->post($this->directory, $this->credentials)->assertRedirect();
        $this->assertAuthenticatedAs($this->user);
    }

    $settings->set('bind', 'changed');
    expect($settings->get('bind'))->toBe('changed')
        ->and($manager->activationId('staff', Capability::Operations))->toBe($operations);
    if ($pending) {
        $this->get(route('filament.cachet.auth.plugins.callback', ['staff', 'office', 'code' => 'linked']))->assertForbidden();
    } else {
        $this->get(Filament::getUrl())->assertRedirect(Filament::getLoginUrl());
    }
    $this->assertGuest();
})->with([true, false]);

it('invalidates an existing sign-in only when a changed default takes effect', function () {
    config(['cachet.plugins.staff.settings' => StaffSettings::class]);
    $manager = app(PluginManager::class);
    $manager->enable('staff', 'cli');
    $this->post($this->directory, $this->credentials)->assertRedirect();
    $this->assertAuthenticatedAs($this->user);

    config(['staff.directory' => 'secondary']);
    $this->get(Filament::getUrl())->assertRedirect(Filament::getLoginUrl());
    $this->assertGuest();

    config(['cachet.plugin_overrides.staff.directory' => 'fixed']);
    $activation = $manager->activationId('staff', Capability::Authentication);
    config(['staff.directory' => 'primary']);
    expect($manager->activationId('staff', Capability::Authentication))->toBe($activation);
});

it('invalidates an existing sign-in when the host rotates an override', function () {
    config(['cachet.plugins.staff.settings' => StaffSettings::class, 'cachet.plugin_overrides.staff.bind' => 'first']);
    app(PluginManager::class)->enable('staff', 'cli');
    $this->post($this->directory, $this->credentials)->assertRedirect();
    $this->assertAuthenticatedAs($this->user);

    config(['cachet.plugin_overrides.staff.bind' => 'second']);
    $this->get(Filament::getUrl())->assertRedirect(Filament::getLoginUrl());
    $this->assertGuest();
});

it('leaves a local login independent of plugin withdrawal', function () {
    app(PluginManager::class)->enable('staff', 'test');
    livewire(Filament::getPanel('cachet')->getLoginRouteAction())->fillForm(['email' => $this->user->email, 'password' => 'password'])
        ->call('authenticate')->assertRedirect();
    config(['cachet.plugins' => []]);
    $this->get(Filament::getUrl())->assertOk();
    $this->assertAuthenticatedAs($this->user);
});

it('requires a form token for starts but not the session-bound provider POST', function () {
    app(PluginManager::class)->enable('staff', 'test');
    $start = route('filament.cachet.auth.plugins.start', ['staff', 'partners']);
    $callback = route('filament.cachet.auth.plugins.callback', ['staff', 'partners']);
    // Laravel normally skips CSRF verification in the testing environment.
    app()->instance('env', 'local');
    $this->post($start)->assertStatus(419);
    $this->post($callback, ['code' => 'linked'])->assertForbidden();
    $this->post($start, ['_token' => csrf_token()])->assertRedirect();
    $this->post($callback, ['code' => 'linked'])->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
});

it('denies a linked user without panel access', function () {
    app(PluginManager::class)->enable('staff', 'test');
    $denied = Mockery::mock(User::class);
    $denied->allows('getAuthIdentifier')->andReturn($this->user->id);
    $denied->expects('canAccessPanel')->with(Filament::getCurrentPanel())->andReturnFalse();
    $provider = Mockery::mock(UserProvider::class);
    $provider->expects('retrieveById')->with((string) $this->user->id)->andReturn($denied);
    Filament::auth()->setProvider($provider);

    $this->post($this->directory, $this->credentials)->assertRedirect(Filament::getLoginUrl());
    $this->assertGuest();
});

it('blocks signed-in starts and limits guest attempts', function () {
    app(PluginManager::class)->enable('staff', 'test');
    foreach (range(1, 5) as $attempt) {
        $this->post($this->directory)->assertRedirect(Filament::getLoginUrl());
    }
    $this->post($this->directory, $this->credentials)->assertTooManyRequests();
    $this->assertGuest();
    $this->actingAs($this->user)->post($this->directory, $this->credentials)->assertForbidden();
});

it('rejects invalid proofs and unlinked subjects without flashing input', function (string $username, string $password) {
    app(PluginManager::class)->enable('staff', 'test');
    $this->post($this->directory, compact('username', 'password'))
        ->assertRedirect(Filament::getLoginUrl())->assertSessionMissing('_old_input');
    $this->assertGuest();
})->with([['linked', 'wrong'], ['linked', ''], ['unlinked', 'valid']]);

it('revokes a signed-in session when the original authorization is lost', function (string $change) {
    app(PluginManager::class)->enable('staff', 'test');
    $this->post($this->directory, $this->credentials)->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
    $this->get(Filament::getUrl())->assertOk();

    match ($change) {
        'withdrawn' => config(['cachet.plugins' => []]),
        'disabled' => $this->plugin->available = false,
        'replaced' => $this->plugin->link = new IdentityLink('opaque:2', (string) $this->user->id),
        'reassigned' => $this->plugin->link = new IdentityLink('opaque:1', '0042'),
        'deleted' => $this->user->delete(),
    };
    $this->get(Filament::getUrl())->assertRedirect(Filament::getLoginUrl());
    $this->assertGuest();
})->with(['withdrawn', 'disabled', 'replaced', 'reassigned', 'deleted']);

it('binds a single callback to the browser and declared verb', function (string $method, string $verb) {
    app(PluginManager::class)->enable('staff', 'test');
    $response = $this->post(route('filament.cachet.auth.plugins.start', ['staff', $method]))->assertRedirect();
    $callback = route('filament.cachet.auth.plugins.callback', ['staff', $method]);
    $response->assertRedirect('https://provider.example/?return='.urlencode($callback));
    $this->call($verb, $callback, ['code' => 'linked'])->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
    expect((string) session()->previousUrl())->not->toContain('code=linked');
    $this->post(route('filament.cachet.auth.logout'))->assertRedirect();
    $this->call($verb, $callback, ['code' => 'linked'])->assertForbidden();
    $this->assertGuest();
})->with([['office', 'GET'], ['partners', 'POST']]);

it('rejects a callback outside its original flow', function (string $change, int $status) {
    app(PluginManager::class)->enable('staff', 'test');
    $this->post(route('filament.cachet.auth.plugins.start', ['staff', 'office']))->assertRedirect();
    $callback = route('filament.cachet.auth.plugins.callback', ['staff', 'office']);
    $parameters = ['code' => 'linked'];
    $verb = 'GET';
    match ($change) {
        'wrong verb' => $verb = 'POST',
        'different browser' => $this->flushSession(),
        'expired' => $this->travel(6)->minutes(),
        'disabled' => $this->plugin->available = false,
        'wrong connection' => $parameters['connection'] = 'partners',
        'nested input' => $parameters['other'] = ['untrusted'],
        'different route' => $callback = str_replace('/office/', '/partners/', $callback),
    };

    $this->call($verb, $callback, $parameters)->assertStatus($status);
    $this->assertGuest();
    $this->get($callback.'?code=linked')->assertForbidden();
})->with([
    ['wrong verb', 405], ['different browser', 403], ['expired', 403], ['disabled', 403],
    ['wrong connection', 302], ['nested input', 302], ['different route', 403],
]);

it('does not revive a challenge after withdrawal and reactivation', function () {
    $manager = app(PluginManager::class);
    $manager->enable('staff', 'test');
    $admin = User::factory()->create(['is_admin' => true]);
    livewire(Filament::getPanel('cachet')->getLoginRouteAction())->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')->assertRedirect();
    Filament::auth()->logout();
    $provider = Filament::getMultiFactorAuthenticationProviders()['app'];
    $this->user->saveAppAuthenticationSecret($provider->generateSecret());
    $this->post($this->directory, $this->credentials)->assertRedirect(route('filament.cachet.auth.plugins.challenge'));
    $this->get(route('filament.cachet.auth.plugins.challenge'))->assertOk();
    $config = config('cachet.plugins');
    config(['cachet.plugins' => []]);
    expect($manager->activationId('staff', Capability::Authentication))->toBeNull();
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    config(['cachet.plugins' => $config]);
    $manager->enable('staff', 'test');
    $this->get(route('filament.cachet.auth.plugins.challenge'))->assertForbidden();
    $this->assertGuest();
});

it('accepts and consumes a Filament recovery code', function () {
    app(PluginManager::class)->enable('staff', 'test');
    $provider = Filament::getMultiFactorAuthenticationProviders()['app'];
    $this->user->saveAppAuthenticationSecret($provider->generateSecret());
    $provider->saveRecoveryCodes($this->user, ['test-recovery-code']);
    $this->post($this->directory, $this->credentials)->assertRedirect(route('filament.cachet.auth.plugins.challenge'));
    livewire(Challenge::class)->set('data.multiFactor.app.useRecoveryCode', true)
        ->set('data.multiFactor.app.recoveryCode', 'test-recovery-code')
        ->call('authenticate')->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh()->getAppAuthenticationRecoveryCodes())->toBeEmpty();
});

it('requires the Filament challenge and rechecks links before accepting a code', function (bool $revoke) {
    app(PluginManager::class)->enable('staff', 'test');
    $provider = Filament::getMultiFactorAuthenticationProviders()['app'];
    $this->user->saveAppAuthenticationSecret($provider->generateSecret());
    $this->post($this->directory, $this->credentials)->assertRedirect(route('filament.cachet.auth.plugins.challenge'));
    $this->assertGuest();

    $challenge = livewire(Challenge::class)->call('authenticate')->assertHasErrors(['data.multiFactor.app.code']);
    $this->assertGuest();
    $challenge->set('data.multiFactor.app.code', $provider->getCurrentCode($this->user));
    if ($revoke) {
        $this->plugin->link = null;
        $challenge->call('authenticate')->assertForbidden();
        $this->assertGuest();

        return;
    }

    $challenge->call('authenticate')->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
})->with([true, false]);
