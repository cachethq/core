<?php

namespace Tests\Feature\Filament\Settings;

use Cachet\Filament\Pages\Settings\ManagePlugins;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Tests\Fixtures\SignInPlugin;
use Filament\Facades\Filament;
use Workbench\App\User;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('cachet'));
    config()->set('cachet.plugins', ['acme' => ['operations' => true]]);
});

it('shows an empty state when no plugins are configured', function () {
    config()->set('cachet.plugins', []);

    actingAs(User::factory()->create(['is_admin' => true]))
        ->get(ManagePlugins::getUrl())
        ->assertOk()
        ->assertSee(__('cachet::plugins.empty'));
});

it('denies plugin settings to non-admins', function () {
    actingAs(User::factory()->create(['is_admin' => false]))
        ->get(ManagePlugins::getUrl())
        ->assertForbidden();
});

it('shows allowed capabilities and waits for confirmation before changing plugin state', function () {
    actingAs($admin = User::factory()->create(['is_admin' => true]));

    $page = livewire(ManagePlugins::class)
        ->assertSee('acme')
        ->assertSee(__('cachet::plugins.capabilities.operations'))
        ->assertSee(__('cachet::plugins.disabled'))
        ->assertSee('mountAction(')
        ->mountAction('enable', ['id' => 'acme'])
        ->assertActionMounted('enable');

    expect(app(PluginManager::class)->listing()['acme']['enabled'])->toBeFalse();

    $page->callMountedAction()
        ->assertSee(__('cachet::plugins.enabled'))
        ->assertSee('mountAction(')
        ->mountAction('disable', ['id' => 'acme'])
        ->assertActionMounted('disable');

    expect(app(PluginManager::class)->listing()['acme']['enabled'])->toBeTrue();
    $this->assertDatabaseHas('cachet_plugin_events', ['plugin' => 'acme', 'actor' => 'user:'.$admin->getAuthIdentifier(), 'enabled' => true]);

    $page->callMountedAction()->assertSee(__('cachet::plugins.disabled'));

    expect(app(PluginManager::class)->listing()['acme']['enabled'])->toBeFalse();
});

it('shows host-managed plugins as read-only and rejects submitted actions', function (string $action) {
    actingAs(User::factory()->create(['is_admin' => true]));
    config()->set('cachet.plugins', []);
    app(PluginRegistry::class)->always('essential', ['operations' => true], 'v1');
    $this->artisan('cachet:plugins:sync')->assertSuccessful();

    livewire(ManagePlugins::class)
        ->assertSeeText('essential')
        ->assertSeeText(__('cachet::plugins.enabled'))
        ->assertSeeText(__('cachet::plugins.managed'))
        ->assertDontSee('mountAction(')
        ->callAction($action, arguments: ['id' => 'essential'])
        ->assertNotified(__('cachet::plugins.managed'));

    expect(app(PluginManager::class)->listing()['essential']['enabled'])->toBeTrue();
})->with(['enable', 'disable']);

it('shows the blocker and effective state of a broken host-managed plugin', function () {
    actingAs(User::factory()->create(['is_admin' => true]));
    config()->set('cachet.plugins', []);
    app()->instance('essential.health', fn (): bool => false);
    app(PluginRegistry::class)->always('essential', ['operations' => true, 'check' => 'essential.health'], 'v1');

    livewire(ManagePlugins::class)
        ->assertSeeText(__('cachet::plugins.disabled'))
        ->assertSeeText(__('cachet::plugins.invalid'))
        ->assertSeeText(__('cachet::plugins.managed'))
        ->assertDontSee('essential.health')
        ->assertDontSee('mountAction(');
});

it('allows disabling a broken active plugin without exposing its failed check', function () {
    actingAs(User::factory()->create(['is_admin' => true]));
    config()->set('cachet.plugins.acme.check', 'acme.health');
    app()->instance('acme.health', fn (): bool => true);
    app(PluginManager::class)->enable('acme', 'cli');
    app()->instance('acme.health', fn (): bool => false);

    livewire(ManagePlugins::class)
        ->assertSee(__('cachet::plugins.invalid'))
        ->assertDontSee('acme.health')
        ->assertSeeText(__('cachet::plugins.disable'))
        ->callAction('disable', arguments: ['id' => 'acme'])
        ->assertSee(__('cachet::plugins.disabled'))
        ->assertDontSeeText(__('cachet::plugins.enable'));

    expect(app(PluginManager::class)->listing()['acme']['enabled'])->toBeFalse();
});

it('prompts for local sign-in when disabling an authentication plugin without recovery access', function () {
    actingAs(User::factory()->create(['is_admin' => true]));
    config()->set('cachet.plugins', ['staff' => ['authentication' => SignInPlugin::class]]);
    app(PluginManager::class)->enable('staff', 'cli');

    livewire(ManagePlugins::class)
        ->callAction('disable', arguments: ['id' => 'staff'])
        ->assertNotified(__('cachet::plugins.recovery'));

    expect(app(PluginManager::class)->listing()['staff']['enabled'])->toBeTrue();
});

it('rejects confirmation after admin access is revoked', function () {
    actingAs($admin = User::factory()->create(['is_admin' => true]));

    $page = livewire(ManagePlugins::class)->mountAction('enable', ['id' => 'acme']);

    $admin->update(['is_admin' => false]);

    $page->callMountedAction()->assertForbidden();

    expect(app(PluginManager::class)->listing()['acme']['enabled'])->toBeFalse();
});

it('shows a safe error when a plugin is no longer configured', function () {
    actingAs(User::factory()->create(['is_admin' => true]));

    livewire(ManagePlugins::class)
        ->callAction('enable', arguments: ['id' => 'missing'])
        ->assertNotified(__('cachet::plugins.unknown'));
});
