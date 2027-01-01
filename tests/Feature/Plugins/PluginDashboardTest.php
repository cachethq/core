<?php

use Cachet\Cachet;
use Cachet\Filament\Pages\Dashboard;
use Cachet\Plugins\PluginManager;
use Cachet\Tests\Fixtures\Plugins\Monitoring;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Workbench\App\User;

beforeEach(function () {
    config()->set('cachet.plugins', ['monitoring' => ['dashboard' => Monitoring::class]]);
    View::addNamespace('monitoring', __DIR__.'/../../Fixtures/Plugins/views');
    Lang::addLines(['monitoring.title' => 'Monitoring events'], 'en');
    Gate::define('view-monitoring', fn (User $user): bool => $user->isAdmin());
    app(PluginManager::class)->enable('monitoring', 'test');
    $this->events = route('filament.cachet.plugins.show', ['monitoring', 'events']);
    $this->preview = route('filament.cachet.plugins.action', ['monitoring', 'events', 'preview']);
});

it('requires a panel login on both routes', function () {
    $this->get($this->events)->assertRedirect(route('filament.cachet.auth.login'));
    $this->postJson($this->preview)->assertUnauthorized();
});

it('hides denied navigation and widgets and denies direct access before loading data', function (bool $restricted) {
    Http::fake();
    Cachet::authorizeDashboardFeatureUsing('monitoring', fn (): bool => ! $restricted);
    View::composer('monitoring::*', fn () => test()->fail('Denied view loaded'));

    try {
        $this->actingAs(User::factory()->create(['is_admin' => $restricted]));
        $this->get(Dashboard::getUrl())->assertOk()->assertDontSee($this->events)->assertDontSee('Recent events');
        $this->get($this->events)->assertForbidden();
        $this->postJson($this->preview, ['form' => 'payload'])->assertForbidden();
    } finally {
        Cachet::authorizeDashboardFeatureUsing('monitoring', fn (): bool => true);
    }
})->with(['page ability' => false, 'host feature' => true]);

it('resolves translated pages and authorized widgets at request time', function () {
    Http::fake();
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->get(Dashboard::getUrl())->assertOk()->assertSee('Monitoring events')->assertSee($this->events)
        ->assertSee('Recent events')->assertSee('Count: count')->assertDontSee('Private data');
    $this->get($this->events)->assertOk()->assertSee('action="'.$this->preview.'"', false)->assertSee('Preview');
    $this->get(route('filament.cachet.plugins.show', ['monitoring', 'stats']))->assertOk()
        ->assertSeeInOrder(['Dashboard: stats', 'Event count', 'Count: count'])->assertDontSee('Private data');
    $this->get(route('filament.cachet.plugins.show', ['monitoring', 'rules']))->assertOk()
        ->assertSeeInOrder(['Checkout', 'production', 'payments', 'Search', 'staging']);
});

it('rejects unknown pages and actions and stops dispatching after disable', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $this->get(route('filament.cachet.plugins.show', ['monitoring', 'missing']))->assertNotFound();
    $this->postJson(route('filament.cachet.plugins.action', ['monitoring', 'events', 'missing']))->assertNotFound();
    $this->postJson($this->preview, ['form' => 'payload', 'values' => ['name' => 'API']])
        ->assertOk()->assertExactJson(['handled' => 'preview']);

    app(PluginManager::class)->disable('monitoring', 'test');
    $this->get($this->events)->assertNotFound();
    $this->postJson($this->preview)->assertNotFound();
});

it('rejects non-JSON transient posts before form validation without flashing input', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post($this->preview, ['values' => ['body' => 'private webhook']])
        ->assertUnsupportedMediaType()->assertJsonStructure(['message'])
        ->assertSessionMissing('_old_input')->assertDontSee('private webhook');
});

it('returns JSON for transient form and handler errors even with an HTML Accept header', function (array $input, string $error) {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->postJson($this->preview, $input + ['values' => ['body' => 'private webhook']], ['Accept' => 'text/html'])
        ->assertUnprocessable()->assertJsonValidationErrors($error)
        ->assertSessionMissing('_old_input')->assertDontSee('private webhook');
})->with([
    'missing' => [[], 'form'],
    'wrong action' => [['form' => 'rule'], 'form'],
    'malformed' => [['form' => ['payload']], 'form'],
    'handler' => [['form' => 'payload'], 'values.name'],
]);

it('rejects a mismatched form on persistent actions but preserves ordinary validation redirects', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $save = route('filament.cachet.plugins.action', ['monitoring', 'events', 'save']);
    $this->postJson($save, ['form' => 'payload'])->assertUnprocessable()->assertJsonValidationErrors('form');
    $this->from($this->events)->post($save, ['form' => 'rule'])->assertRedirect($this->events)
        ->assertSessionHasErrors('values.name')->assertSessionHasInput('form', 'rule');
});
