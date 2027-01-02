<?php

use Cachet\Plugin\Capability;
use Cachet\Plugin\HasSettings;
use Cachet\Plugin\StatusPagePlugin;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;
use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Tests\Fixtures\ConfigurablePlugin;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class ConfigurableNotice implements HasSettings, StatusPagePlugin
{
    public function id(): string
    {
        return 'acme';
    }

    public function extensions(): array
    {
        return [];
    }

    public function settings(): Form
    {
        return new Form('auth', 'save', 'Save', [Field::secret('token', 'Token', required: true)]);
    }
}

beforeEach(function () {
    config(['cachet.plugins' => ['acme' => ['operations' => true, 'settings' => ConfigurablePlugin::class]]]);
});

it('requires settings before activation and preserves them across lifecycle changes', function () {
    $manager = app(PluginManager::class);
    $settings = app(PluginRegistry::class)->config('acme');
    expect($manager->listing()['acme']['blocker'])->toBe('missing_settings')
        ->and(fn () => $manager->enable('acme', 'cli'))->toThrow(PluginException::class, 'missing_settings');
    $settings->set('endpoint', 'https://example.org');
    $manager->enable('acme', 'cli');
    $activation = $manager->activationId('acme', Capability::Operations);
    $settings->save(['timeout' => 3.5, 'token' => 'sensitive'], 'user:42');
    expect($activation)->not->toBeNull()->and($manager->activationId('acme', Capability::Operations))->toBe($activation);
    $manager->disable('acme', 'cli');
    $manager->enable('acme', 'cli');
    $row = DB::table('plugins')->sole();
    $event = DB::table('plugin_events')->where('actor', 'user:42')->sole();
    expect(json_decode($row->config, true))->toEqual(['endpoint' => 'https://example.org', 'timeout' => 3.5])
        ->and($row->secrets)->not->toContain('sensitive')
        ->and(json_decode(Crypt::decryptString($row->secrets), true))->toBe(['token' => 'sensitive'])
        ->and($event->enabled)->toBeNull()->and(json_decode($event->changed_keys))->toEqualCanonicalizing(['timeout', 'token'])
        ->and($settings->all())->not->toHaveKey('token')->and($settings->get('token'))->toBe('sensitive');
    $settings->forget('timeout');
    expect($settings->get('timeout'))->toBe(10);
    $settings->forget('token');
    expect(DB::table('plugins')->value('secrets'))->toBeNull();
});

it('pins an explicit default across upgrades until the plugin forgets it', function () {
    $registry = app(PluginRegistry::class);
    $settings = $registry->config('acme');
    $settings->set('timeout', 10.0);
    $revision = $settings->revision();
    $settings->set('timeout', 10.0);
    expect($settings->revision())->toBe($revision);

    config(['acme.timeout' => 15]);
    $upgraded = $registry->config('acme');
    expect($upgraded->get('timeout'))->toBe(10);
    expect(json_decode(DB::table('plugin_events')->sole()->changed_keys))->toBe(['timeout']);

    $upgraded->forget('timeout');
    expect($upgraded->get('timeout'))->toBe(15);
    $this->assertDatabaseHas('plugins', ['plugin' => 'acme', 'config' => null]);
});

it('shares reads within a scope but refreshes on writes and new jobs', function () {
    $registry = app(PluginRegistry::class);
    $settings = $registry->config('acme');
    $settings->save(['endpoint' => 'https://example.org', 'token' => 'first'], 'cli');
    app()->forgetScopedInstances();
    DB::enableQueryLog();
    DB::flushQueryLog();
    expect($settings->get('timeout'))->toBe(10)
        ->and($registry->config('acme')->get('token'))->toBe('first')
        ->and($settings->get('token'))->toBe('first')
        ->and($settings->all())->not->toHaveKey('token')
        ->and(DB::getQueryLog())->toHaveCount(1);
    DB::disableQueryLog();
    $registry->config('acme')->set('token', 'second');
    expect($settings->get('token'))->toBe('second');
    DB::table('plugins')->where('plugin', 'acme')->update(['secrets' => null]);
    app()->forgetScopedInstances();
    expect($settings->get('token'))->toBeNull();
});

it('discards values read inside a rolled back transaction', function () {
    $settings = app(PluginRegistry::class)->config('acme');
    $settings->set('timeout', 5);
    DB::beginTransaction();
    $settings->set('timeout', 20);
    expect($settings->get('timeout'))->toBe(20);
    DB::rollBack();
    expect($settings->get('timeout'))->toBe(5);
});

it('locks overrides without persisting them or leaking secrets', function () {
    config(['cachet.plugin_overrides.acme' => ['endpoint' => 'https://host.example.org', 'token' => 'host-secret', 'alerts' => false]]);
    $settings = app(PluginRegistry::class)->config('acme');
    expect($settings->get('token'))->toBe('host-secret')->and($settings->all())->not->toHaveKey('token')
        ->and($settings->isLocked('alerts'))->toBeTrue()
        ->and(fn () => $settings->forget('token'))->toThrow(PluginException::class)
        ->and(fn () => $settings->set('alerts', true))->toThrow(PluginException::class);
    $settings->set('method', 'POST');
    expect(json_decode(DB::table('plugins')->value('config'), true))->toBe(['method' => 'POST']);
});

it('rejects invalid changes atomically', function (string $key, mixed $value) {
    $settings = app(PluginRegistry::class)->config('acme');
    expect(fn () => $settings->save(['endpoint' => 'https://example.org', $key => $value], 'cli'))->toThrow(PluginException::class);
    $this->assertDatabaseCount('plugins', 0);
    $this->assertDatabaseCount('plugin_events', 0);
})->with([['unknown', true], ['alerts', 'false'], ['method', 'DELETE'], ['timeout', INF], ['token', ['nested']], ['endpoint', ' '], ['endpoint', 'not-a-url'], ['timeout', 0], ['timeout', 60.1]]);

it('rejects mismatched settings ownership', function () {
    config(['cachet.plugins.other' => ['operations' => true, 'settings' => ConfigurablePlugin::class]]);
    expect(fn () => app(PluginRegistry::class)->config('other'))->toThrow(PluginException::class);
});

it('discovers settings on capabilities and suspends work when required host secrets disappear', function () {
    config(['cachet.plugins.acme' => ['status_page' => ConfigurableNotice::class], 'cachet.plugin_overrides.acme.token' => 'host-token']);
    $manager = app(PluginManager::class);
    $manager->enable('acme', 'cli');
    expect($manager->listing()['acme']['configurable'])->toBeTrue()
        ->and($manager->active(Capability::StatusPage))->toHaveKey('acme');
    config(['cachet.plugin_overrides' => []]);
    expect($manager->active(Capability::StatusPage))->toBeEmpty();
    $settings = app(PluginRegistry::class)->config('acme');
    $settings->set('token', 'replacement');
    expect(fn () => $settings->forget('token'))->toThrow(PluginException::class, 'missing_settings')
        ->and($manager->active(Capability::StatusPage))->toHaveKey('acme');
});
