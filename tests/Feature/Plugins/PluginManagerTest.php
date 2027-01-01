<?php

use Cachet\Plugin\Capability;
use Cachet\Plugin\PluginState;
use Cachet\Plugin\PluginStateUnavailable;
use Cachet\Plugin\StatusPageExtension;
use Cachet\Plugin\StatusPageHook;
use Cachet\Plugin\StatusPagePlugin;
use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Tests\Fixtures\SignInPlugin;
use Cachet\View\RenderHook;
use Cachet\View\ViewManager;
use Filament\Facades\Filament;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Workbench\App\User;

use function Pest\Livewire\livewire;

class LifecycleNotice implements StatusPagePlugin
{
    public function id(): string
    {
        return 'monitor';
    }

    public function extensions(): array
    {
        return [
            new StatusPageExtension('notice', StatusPageHook::Banner, 'cachet::components.demo-callout'),
            new StatusPageExtension('footer', StatusPageHook::Footer, 'cachet::components.demo-callout', ['a', 'b']),
        ];
    }
}

it('discovers optional plugins without config and refuses conflicting declarations', function () {
    // Testbench filters third-party packages. Exercise Laravel's production manifest instead.
    $manifest = new PackageManifest(app('files'), base_path(), null);
    $manifest->manifest = [
        'example/monitor' => ['cachet-plugins' => [
            ['id' => 'monitor', 'status_page' => LifecycleNotice::class],
            ['id' => 'duplicate', 'operations' => true],
        ]],
        'example/other' => ['cachet-plugins' => [['id' => 'duplicate', 'operations' => true]]],
    ];
    $manager = new PluginManager(new PluginRegistry($manifest));
    expect($manager->listing()['monitor']['enabled'])->toBeFalse();
    $manager->enable('monitor', 'cli');
    expect($manager->active(Capability::StatusPage))->toHaveKey('monitor');
    expect(fn () => $manager->enable('duplicate', 'cli'))->toThrow(PluginException::class, 'invalid');

    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    $manager->enable('monitor', 'cli');
    expect($manager->active(Capability::StatusPage))->toBeEmpty();
    expect($manager->isEnabled('monitor', Capability::Operations))->toBeTrue();
});

it('keeps host capabilities independent of optional activation and administrator commands', function () {
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    app(PluginRegistry::class)->always('monitor', ['status_page' => LifecycleNotice::class], 'v1');
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    $state = app(PluginState::class);
    expect($state->isEnabled('monitor', Capability::Operations))->toBeFalse();
    $token = $state->activationId('monitor', Capability::StatusPage);
    expect($token)->toBeString();
    $this->artisan('cachet:plugin:disable monitor')->assertFailed();
    $this->artisan('cachet:plugin:enable monitor')->assertFailed();
    expect(app(PluginState::class)->activationId('monitor', Capability::StatusPage))->toBe($token);
    expect(app(ViewManager::class)->renderHook(RenderHook::STATUS_PAGE_BANNER)->toHtml())->toContain('demo-callout');

    app()->forgetInstance(PluginRegistry::class);
    app(PluginRegistry::class)->always('monitor', ['status_page' => LifecycleNotice::class], 'v2');
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    expect(app(PluginState::class)->activationId('monitor', Capability::StatusPage))->toBeString()->not->toBe($token);
});

it('does not let a worker with an old manifest revoke a newer activation', function () {
    $manager = app(PluginManager::class);
    $current = ['monitor' => ['operations' => true, 'status_page' => LifecycleNotice::class]];
    config(['cachet.plugins' => $current]);
    $manager->enable('monitor', 'cli');
    $token = $manager->activationId('monitor', Capability::Operations);

    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    expect($manager->listing()['monitor']['enabled'])->toBeFalse();
    expect($manager->isEnabled('monitor', Capability::Operations))->toBeFalse();

    config(['cachet.plugins' => $current]);
    expect($manager->activationId('monitor', Capability::Operations))->toBe($token);
    $this->assertDatabaseCount('cachet_plugin_events', 1);
});

it('requires fresh approval after host ownership ends even for identical capabilities', function () {
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    $optional = app(PluginManager::class);
    $optional->enable('monitor', 'cli');
    $first = $optional->activationId('monitor', Capability::Operations);

    app()->forgetInstance(PluginRegistry::class);
    app(PluginRegistry::class)->always('monitor', ['operations' => true], 'v1');
    $host = app(PluginManager::class);
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    $managed = $host->activationId('monitor', Capability::Operations);
    expect($managed)->toBeString()->not->toBe($first);
    expect($optional->isEnabled('monitor', Capability::Operations))->toBeFalse();
    expect(fn () => $optional->enable('monitor', 'cli'))->toThrow(PluginException::class, 'managed');
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    expect($host->activationId('monitor', Capability::Operations))->toBe($managed);

    app()->forgetInstance(PluginRegistry::class);
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    expect($host->isEnabled('monitor', Capability::Operations))->toBeFalse();
    expect($optional->isEnabled('monitor', Capability::Operations))->toBeFalse();
    $optional->enable('monitor', 'cli');
    expect($optional->activationId('monitor', Capability::Operations))->toBeString()->not->toBe($first)->not->toBe($managed);
    $this->assertDatabaseCount('cachet_plugin_events', 4);
});

it('keeps the same worker in sync with idempotent operator commands', function () {
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    $state = app(PluginState::class);
    expect($state->activationId('monitor', Capability::Operations))->toBeNull();
    $this->artisan('cachet:plugins')->expectsOutputToContain('monitor')->assertSuccessful();
    $this->artisan('cachet:plugin:enable monitor')->assertSuccessful();
    $token = $state->activationId('monitor', Capability::Operations);
    expect($token)->toBeString();
    expect($state->isEnabled('monitor', Capability::Dashboard))->toBeFalse();
    $this->artisan('cachet:plugin:enable monitor')->assertSuccessful();
    expect($state->activationId('monitor', Capability::Operations))->toBe($token);
    $this->artisan('cachet:plugin:disable monitor')->assertSuccessful();
    $this->artisan('cachet:plugin:disable monitor')->assertSuccessful();
    expect($state->isEnabled('monitor', Capability::Operations))->toBeFalse();
    app(PluginManager::class)->enable('monitor', 'user:42');
    expect($state->activationId('monitor', Capability::Operations))->toBeString()->not->toBe($token);
    expect(DB::table('cachet_plugin_events')->orderBy('id')->pluck('actor')->all())->toBe(['cli', 'cli', 'user:42']);
});

it('rejects invalid registrations without exposing internal errors', function (array $config) {
    config(['cachet.plugins' => ['bad' => $config]]);
    $this->artisan('cachet:plugin:enable bad')->assertFailed();
    expect(app(PluginManager::class)->listing()['bad']['blocker'])->toBe('invalid');
    expect(app(PluginState::class)->isEnabled('bad', Capability::Operations))->toBeFalse();
})->with([
    'typo' => [['operation' => true]],
    'mismatched ID' => [['status_page' => LifecycleNotice::class]],
    'wrong interface' => [['dashboard' => LifecycleNotice::class]],
    'string boolean' => [['operations' => 'true']],
    'missing class' => [['authentication' => 'UnavailablePlugin']],
]);

it('refuses activation until the plugin schema is ready', function () {
    config(['cachet.plugins' => ['monitor' => ['operations' => true, 'check' => LifecycleReadiness::class]]]);
    $this->artisan('cachet:plugin:enable monitor')->assertFailed();
    expect(app(PluginState::class)->isEnabled('monitor', Capability::Operations))->toBeFalse();
    Schema::create('monitor_alerts', fn ($table) => $table->id());
    $this->artisan('cachet:plugin:enable monitor')->assertSuccessful();
});

class LifecycleReadiness
{
    public function __invoke(): bool
    {
        return Schema::hasTable('monitor_alerts');
    }
}

it('requires fresh approval after a capability changes', function () {
    $manager = app(PluginManager::class);
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    $manager->enable('monitor', 'cli');
    $token = $manager->activationId('monitor', Capability::Operations);
    config(['cachet.plugins' => ['monitor' => ['status_page' => LifecycleNotice::class]]]);
    expect($manager->isEnabled('monitor', Capability::Operations))->toBeFalse();
    expect($manager->isEnabled('monitor', Capability::StatusPage))->toBeFalse();
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    expect($manager->isEnabled('monitor', Capability::Operations))->toBeFalse();
    $manager->enable('monitor', 'cli');
    expect($manager->activationId('monitor', Capability::Operations))->not->toBe($token);
});

it('renders enabled public views once per matching hook and stops on disable', function () {
    config(['cachet.plugins' => ['monitor' => ['status_page' => LifecycleNotice::class]]]);
    $views = app(ViewManager::class);
    expect($views->renderHook(RenderHook::STATUS_PAGE_BANNER)->toHtml())->toBeEmpty();
    $manager = app(PluginManager::class);
    $manager->enable('monitor', 'cli');
    $this->get(route('cachet.status-page'))->assertOk()->assertSee('demo-callout');
    expect($views->renderHook(RenderHook::FOOTER)->toHtml())->toBeEmpty();
    expect(substr_count($views->renderHook(RenderHook::FOOTER, ['a', 'b'])->toHtml(), 'data-component="demo-callout"'))->toBe(1);
    $manager->disable('monitor', 'cli');
    expect($views->renderHook(RenderHook::STATUS_PAGE_BANNER)->toHtml())->toBeEmpty();
});

it('requires a recent independent administrator login before disabling authentication', function () {
    config(['cachet.plugins' => ['staff' => ['authentication' => SignInPlugin::class]]]);
    $admin = User::factory()->create(['is_admin' => true]);
    $manager = app(PluginManager::class);
    $manager->enable('staff', 'cli');
    Auth::login($admin);
    $this->artisan('cachet:plugin:disable staff')->assertFailed();
    expect($manager->isEnabled('staff', Capability::Authentication))->toBeTrue();

    $credentials = ['email' => $admin->email, 'password' => 'password'];
    expect(Auth::attempt($credentials))->toBeTrue();
    $this->artisan('cachet:plugin:disable staff')->assertFailed();
    Auth::logout();
    $login = Filament::getPanel('cachet')->getLoginRouteAction();
    livewire($login)->fillForm($credentials)->call('authenticate')->assertRedirect();
    Auth::logout();
    $this->travel(16)->minutes();
    $this->artisan('cachet:plugin:disable staff')->assertFailed();
    livewire($login)->fillForm($credentials)->call('authenticate')->assertRedirect();
    $admin->update(['is_admin' => false]);
    $this->artisan('cachet:plugin:disable staff')->assertFailed();
    $admin->update(['is_admin' => true]);
    $this->artisan('cachet:plugin:disable staff')->assertSuccessful();
    expect($manager->isEnabled('staff', Capability::Authentication))->toBeFalse();
});

it('requires completed local MFA to reconcile a removed authentication plugin', function () {
    config(['cachet.plugins' => ['staff' => ['authentication' => SignInPlugin::class]]]);
    app(PluginManager::class)->enable('staff', 'cli');
    config(['cachet.plugins' => []]);
    app(PluginRegistry::class)->always('reports', ['operations' => true], 'v1');
    $admin = User::factory()->create(['is_admin' => true]);
    $provider = Filament::getMultiFactorAuthenticationProviders()['app'];
    $admin->saveAppAuthenticationSecret($provider->generateSecret());
    $login = livewire(Filament::getPanel('cachet')->getLoginRouteAction())
        ->fillForm(['email' => $admin->email, 'password' => 'password'])->call('authenticate');
    $this->assertGuest();
    $this->artisan('cachet:plugins:sync')->expectsOutputToContain(__('cachet::plugins.recovery'))->assertFailed();
    $this->assertDatabaseCount('cachet_plugin_events', 1);
    expect(app(PluginManager::class)->isEnabled('reports', Capability::Operations))->toBeFalse();

    $login->set('data.multiFactor.app.code', $provider->getCurrentCode($admin))->call('authenticate')->assertRedirect();
    $this->artisan('cachet:plugins:sync')->assertSuccessful();
    expect(app(PluginManager::class)->isEnabled('reports', Capability::Operations))->toBeTrue();
    $this->assertDatabaseHas('cachet_plugin_events', ['plugin' => 'staff', 'enabled' => false, 'actor' => 'sync']);
});

it('fails closed with missing storage', function () {
    config(['cachet.plugins' => ['monitor' => ['operations' => true]]]);
    Schema::drop('cachet_plugins');
    $manager = app(PluginManager::class);
    expect(fn () => $manager->activationId('monitor', Capability::Operations))->toThrow(PluginStateUnavailable::class);
    expect($manager->isEnabled('monitor', Capability::Operations))->toBeFalse();
    expect($manager->listing()['monitor']['blocker'])->toBe('unavailable');
    expect(fn () => $manager->enable('monitor', 'cli'))->toThrow(PluginException::class, 'unavailable');
});
