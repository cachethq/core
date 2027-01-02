<?php

namespace Tests\Feature\Filament\Settings;

use Cachet\Filament\Pages\Settings\ManagePlugins;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Tests\Fixtures\ConfigurablePlugin;
use Cachet\Tests\Fixtures\SignInPlugin;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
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
    $this->assertDatabaseHas('plugin_events', ['plugin' => 'acme', 'actor' => 'user:'.$admin->getAuthIdentifier(), 'enabled' => true]);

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

describe('plugin configuration', function () {
    beforeEach(function () {
        config()->set('cachet.plugins.acme.settings', ConfigurablePlugin::class);
        actingAs($this->admin = User::factory()->create(['is_admin' => true]));
    });

    it('keeps Disable available when a settings definition breaks', function () {
        app(PluginRegistry::class)->config('acme')->set('endpoint', 'https://example.org');
        app(PluginManager::class)->enable('acme', 'cli');
        config(['cachet.plugins.acme.settings' => 'MissingSettings']);

        livewire(ManagePlugins::class)->assertSeeText(__('cachet::plugins.invalid'))
            ->assertSeeText(__('cachet::plugins.enabled'))->assertSee('mountAction(')
            ->assertDontSeeText(__('cachet::plugins.configure'))
            ->callAction('disable', arguments: ['id' => 'acme']);
        $this->assertDatabaseHas('plugins', ['plugin' => 'acme', 'activation' => null]);
    });

    it('translates plugin settings without changing option values', function () {
        app('translator')->addLines([
            'acme.endpoint' => 'Adresse du serveur', 'acme.help' => 'Indiquez une URL',
            'acme.get' => 'Lecture', 'acme.save' => 'Enregistrer',
        ], app()->getLocale());

        $page = livewire(ManagePlugins::class)->mountAction('configure', ['id' => 'acme'])
            ->assertSchemaStateSet(['method' => 'GET']);
        expect(json_encode($page->effects))->toContain('Adresse du serveur', 'Indiquez une URL', 'Lecture', 'Enregistrer');
    });

    it('preserves inherited values and explicit choices until reset on save', function () {
        $registry = app(PluginRegistry::class);
        $settings = $registry->config('acme');
        $settings->set('timeout', 10);
        $page = livewire(ManagePlugins::class)->mountAction('configure', ['id' => 'acme']);
        expect(json_encode($page->effects))->toContain('Reset to default', 'Default: Disabled');
        $page->fillForm(['endpoint' => 'https://example.org'])->callMountedAction()->assertHasNoFormErrors();
        expect(json_decode(DB::table('plugins')->sole()->config, true))->toEqual(['endpoint' => 'https://example.org', 'timeout' => 10]);

        $page->mountAction('configure', ['id' => 'acme'])->fillForm(['_reset.timeout' => true])->callMountedAction();
        config(['acme.timeout' => 15]);
        expect($registry->config('acme')->get('timeout'))->toBe(15);
        expect(json_decode(DB::table('plugin_events')->latest('id')->first()->changed_keys))->toBe(['timeout']);
        $page->mountAction('configure', ['id' => 'acme']);
        expect(json_encode($page->effects))->toContain('Default: 15')->not->toContain('Reset to default');
    });

    it('leaves an optional toggle unset until edited and saves it when switched off again', function () {
        $settings = app(PluginRegistry::class)->config('acme');
        $page = livewire(ManagePlugins::class);
        $page->callAction('configure', ['endpoint' => 'https://example.org'], arguments: ['id' => 'acme']);
        expect($settings->all())->not->toHaveKey('digest');
        expect(json_decode(DB::table('plugin_events')->sole()->changed_keys))->toBe(['endpoint']);

        $page->callAction('configure', ['digest' => true], arguments: ['id' => 'acme']);
        expect($settings->get('digest'))->toBeTrue();
        $page->callAction('configure', ['digest' => false], arguments: ['id' => 'acme']);
        expect($settings->get('digest'))->toBeFalse();
    });

    it('keeps whole-number float defaults inherited when saving other fields', function () {
        config(['acme.timeout' => 10.0]);
        livewire(ManagePlugins::class)->callAction('configure', ['endpoint' => 'https://example.org'], arguments: ['id' => 'acme']);

        config(['acme.timeout' => 15]);
        expect(app(PluginRegistry::class)->config('acme')->get('timeout'))->toBe(15);
        expect(json_decode(DB::table('plugin_events')->sole()->changed_keys))->toBe(['endpoint']);
    });

    it('pins a manually entered default but ignores resets of host-managed settings', function () {
        $settings = app(PluginRegistry::class)->config('acme');
        $settings->save(['timeout' => 30, 'alerts' => true, 'endpoint' => 'https://example.org'], 'cli');
        config(['cachet.plugin_overrides.acme.alerts' => false]);

        livewire(ManagePlugins::class)->callAction('configure', ['timeout' => 10, '_reset.alerts' => true], arguments: ['id' => 'acme'])
            ->assertNotified(__('cachet::plugins.saved'));

        config(['acme.timeout' => 15, 'cachet.plugin_overrides' => []]);
        expect(app(PluginRegistry::class)->config('acme')->all())->toMatchArray(['timeout' => 10, 'alerts' => true]);
    });

    it('rejects settings opened before a deployment change', function (bool $override) {
        if ($override) {
            config(['cachet.plugin_overrides.acme.timeout' => 25]);
        }
        $page = livewire(ManagePlugins::class)->mountAction('configure', ['id' => 'acme'])
            ->fillForm(['endpoint' => 'https://example.org']);

        config($override ? ['cachet.plugin_overrides' => []] : ['acme.timeout' => 15]);
        $page->callMountedAction()->assertSeeText(__('cachet::plugins.settings_conflict'));
        $this->assertDatabaseCount('plugin_events', 0);
    })->with([true, false]);

    it('rejects a stale form instead of overwriting a concurrent edit', function () {
        $settings = app(PluginRegistry::class)->config('acme');
        $page = livewire(ManagePlugins::class)->mountAction('configure', ['id' => 'acme'])
            ->fillForm(['endpoint' => 'https://first.example.org', 'timeout' => 4]);
        $settings->set('endpoint', 'https://second.example.org');
        $page->callMountedAction()->assertSeeText(__('cachet::plugins.settings_conflict'));
        expect($settings->get('endpoint'))->toBe('https://second.example.org')->and($settings->get('timeout'))->toBe(10);
        $this->assertDatabaseCount('plugin_events', 1);
        $page->mountAction('configure', ['id' => 'acme'])->assertSchemaStateSet(['endpoint' => 'https://second.example.org'])
            ->fillForm(['timeout' => 4])->callMountedAction()
            ->assertDontSeeText(__('cachet::plugins.settings_conflict'))
            ->assertNotified(__('cachet::plugins.saved'));
        expect($settings->get('timeout'))->toBe(4);
    });

    it('validates field constraints before saving a configuration', function () {
        livewire(ManagePlugins::class)->mountAction('configure', ['id' => 'acme'])
            ->fillForm(['endpoint' => 'ftp://example.org', 'timeout' => 0])->callMountedAction()
            ->assertHasFormErrors(['endpoint', 'timeout' => 'min']);
        $this->assertDatabaseCount('plugin_events', 0);
    });

    it('rejects configuration when the form is unavailable', function (bool $mounted) {
        $page = livewire(ManagePlugins::class);
        if ($mounted) {
            $page->mountAction('configure', ['id' => 'acme'])->fillForm(['endpoint' => 'valid']);
            config()->set('cachet.plugins.acme', ['operations' => true]);
            $page->callMountedAction();
        } else {
            $page->mountAction('configure', ['id' => 'unknown']);
        }

        $page->assertNotified(__('cachet::plugins.invalid'))->assertActionNotMounted('configure');
        $this->assertDatabaseCount('plugin_events', 0);
    })->with([true, false]);

    it('configures a blocked plugin and saves typed settings as the administrator', function () {
        livewire(ManagePlugins::class)
            ->assertSeeText(__('cachet::plugins.missing_settings'))
            ->assertSeeText(__('cachet::plugins.configure'))
            ->mountAction('configure', ['id' => 'acme'])
            ->assertSchemaStateSet(['timeout' => 10, 'method' => 'GET', 'alerts' => false])
            ->fillForm(['endpoint' => 'https://example.org', 'timeout' => '3.5', 'method' => 'POST', 'alerts' => true])
            ->callMountedAction()
            ->assertNotified(__('cachet::plugins.saved'))
            ->assertSeeText(__('cachet::plugins.enable'));

        expect(app(PluginRegistry::class)->config('acme')->all())->toMatchArray([
            'endpoint' => 'https://example.org', 'timeout' => 3.5, 'method' => 'POST', 'alerts' => true,
        ]);
        $this->assertDatabaseHas('plugin_events', ['plugin' => 'acme', 'actor' => 'user:'.$this->admin->getAuthIdentifier()]);
    });

    it('never returns secrets on validation failure, replacement, retention or removal', function () {
        $settings = app(PluginRegistry::class)->config('acme');
        $settings->save(['token' => 'stored-secret'], 'cli');

        $page = livewire(ManagePlugins::class)
            ->mountAction('configure', ['id' => 'acme']);
        expect(json_encode([$page->snapshot, $page->effects]))->toContain(__('cachet::plugins.secret_saved'))->not->toContain('stored-secret');

        // Deferred password input and submission arrive in the same Livewire request.
        $submit = [['method' => 'callMountedAction', 'params' => [], 'path' => '']];
        $page->update($submit, ['mountedActions.0.data._secrets.token' => 'submitted-secret'])
            ->assertHasFormErrors(['endpoint' => 'required']);
        expect(json_encode([$page->snapshot, $page->effects]))->not->toContain('stored-secret', 'submitted-secret');
        expect($settings->get('token'))->toBe('stored-secret');

        $page->update($submit, [
            'mountedActions.0.data.endpoint' => 'https://example.org',
            'mountedActions.0.data._secrets.token' => 'replacement-secret',
        ])->assertNotified(__('cachet::plugins.saved'));
        expect(json_encode([$page->snapshot, $page->effects]))->not->toContain('replacement-secret');
        expect($settings->get('token'))->toBe('replacement-secret');

        $page->callAction('configure', ['_secrets.token' => ''], arguments: ['id' => 'acme'])
            ->assertNotified(__('cachet::plugins.saved'));
        expect($settings->get('token'))->toBe('replacement-secret');

        $page->callAction('configure', ['_remove.token' => true], arguments: ['id' => 'acme'])
            ->assertNotified(__('cachet::plugins.saved'));
        expect($settings->get('token'))->toBeNull();
    });

    it('disables host settings and ignores forged changes', function () {
        config()->set('cachet.plugin_overrides.acme', ['endpoint' => 'https://host.example.org', 'token' => 'host-secret']);

        $page = livewire(ManagePlugins::class)
            ->mountAction('configure', ['id' => 'acme'])
            ->assertFormFieldIsDisabled('endpoint')
            ->assertFormFieldIsDisabled('_secrets.token');
        expect(json_encode([$page->snapshot, $page->effects]))->toContain(__('cachet::plugins.locked'))->not->toContain('host-secret');

        $page->fillForm(['endpoint' => 'forged', 'timeout' => '42'])->callMountedAction()
            ->assertNotified(__('cachet::plugins.saved'));
        config()->set('cachet.plugin_overrides.acme', []);
        $settings = app(PluginRegistry::class)->config('acme');
        expect($settings->get('endpoint'))->toBeNull()->and($settings->get('timeout'))->toBe(42);
    });

    it('checks admin access again when opening or saving settings', function (bool $mounted) {
        $page = livewire(ManagePlugins::class);
        if ($mounted) {
            $page->mountAction('configure', ['id' => 'acme'])->fillForm(['endpoint' => 'valid']);
        }

        $this->admin->update(['is_admin' => false]);

        if ($mounted) {
            $page->callMountedAction()->assertForbidden();
        } else {
            $page->call('mountAction', 'configure', ['id' => 'acme'])->assertForbidden();
        }
        $this->assertDatabaseCount('plugin_events', 0);
    })->with([true, false]);
});
