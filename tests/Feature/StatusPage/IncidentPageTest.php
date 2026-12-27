<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Settings\AppSettings;
use Workbench\App\User;

it('shows notes without a status on the timeline and incident page', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::investigating, 'message' => 'Reports of timeouts.']);
    $incident->updates()->create(['status' => null, 'message' => 'Next update in an hour.']);

    foreach ([route('cachet.status-page'), route('cachet.status-page.incident', $incident)] as $url) {
        $this->get($url)->assertSeeTextInOrder(['Next update in an hour.', 'Investigating', 'Reports of timeouts.']);
    }
});

it('never exposes a public incident private note to status page or API viewers', function (bool $authenticated) {
    if ($authenticated) {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    $incident = Incident::factory()->create([
        'visible' => ResourceVisibilityEnum::guest,
        'message' => 'Public incident message',
        'private_note' => 'Internal ticket SEC-482',
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee('Public incident message')
        ->assertDontSee('Internal ticket SEC-482');

    $this->getJson('/status/api/incidents/'.$incident->id)
        ->assertOk()
        ->assertJsonPath('data.attributes.message', 'Public incident message')
        ->assertJsonMissingPath('data.attributes.private_note')
        ->assertDontSee('Internal ticket SEC-482');
})->with([false, true]);

it('shows the affected components on the incident page', function (bool $showTags) {
    $component = Component::factory()->create(['name' => 'API']);
    $component->syncTags(['Edge service']);
    $settings = app(AppSettings::class);
    $settings->show_component_tags = $showTags;
    $settings->save();
    $incident = Incident::factory()->create();
    $incident->components()->attach($component, [
        'component_status' => ComponentStatusEnum::performance_issues->value,
    ]);

    $response = $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee(__('cachet::incident.affected_components_header'))
        ->assertSeeInOrder([__('cachet::incident.affected_components_header'), $component->name, 'Performance issues'])
        ->assertSee('Back to status')
        ->assertDontSee('data-component="status-summary"', escape: false)
        ->assertDontSee(__('Affected Components').': '.$component->name);

    if ($showTags) {
        $response->assertSeeText('Edge service');
    } else {
        $response->assertDontSeeText('Edge service');
    }
})->with([true, false]);

it('shows elapsed time since the previous incident entry', function () {
    $reportedAt = now()->subHour()->startOfMinute();
    $incident = Incident::factory()->create(['occurred_at' => $reportedAt, 'message' => 'Search stopped responding.']);
    $incident->updates()->forceCreate(['status' => IncidentStatusEnum::investigating, 'message' => 'Investigating requests.', 'created_at' => $reportedAt->copy()->addMinutes(5)]);
    $incident->updates()->forceCreate(['status' => IncidentStatusEnum::fixed, 'message' => 'Restored search.', 'created_at' => $reportedAt->copy()->addMinutes(35)]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSeeTextInOrder(['Fixed', '30 minutes later', 'Restored search.', '5 minutes later', 'Investigating requests.', 'Reported', 'Search stopped responding.']);
});

it('does not show the affected components box when none are attached', function () {
    $incident = Incident::factory()->create();

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertDontSee(__('cachet::incident.affected_components_header'));
});

it('does not render raw html in incident messages', function () {
    $incident = Incident::factory()->create([
        'message' => 'We are **investigating**. <script>alert(1)</script>',
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee('<strong>investigating</strong>', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

it('uses the incident name as the page heading', function () {
    $incident = Incident::factory()->create(['name' => 'API connectivity']);

    $page = $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->getContent();

    expect($page)->toMatch('/<h1[^>]*>\s*API connectivity\s*<\/h1>/');
});

it('renders stable incident page attributes', function () {
    $component = Component::factory()->create();
    $incident = Incident::factory()->create();
    $incident->components()->attach($component, [
        'component_status' => ComponentStatusEnum::performance_issues->value,
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee('data-page="incident"', escape: false)
        ->assertSee('data-component="affected-components"', escape: false)
        ->assertSee('data-component="incident"', escape: false)
        ->assertSee('data-component="incident-update"', escape: false)
        ->assertSee('data-component="incident-update-status"', escape: false)
        ->assertSee('data-component="badge"', escape: false)
        ->assertSee('data-component="timestamp"', escape: false)
        ->assertSee('data-component="page-navigation"', escape: false)
        ->assertSee('data-slot="main"', escape: false)
        ->assertSee('data-slot="indicator"', escape: false)
        ->assertSee('data-slot="message"', escape: false);
});
