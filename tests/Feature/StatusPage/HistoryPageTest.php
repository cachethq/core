<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Models\Update;
use Cachet\Settings\AppSettings;

it('offers a reset when the last filtered component is disabled', function () {
    $component = Component::factory()->disabled()->create();
    $this->get(route('cachet.status-page.history', ['components' => [$component->id]]))->assertOk()
        ->assertSee('No matching incidents or maintenance.')
        ->assertSee('Clear filters')->assertSee(route('cachet.status-page.history'));
});

it('filters visible history by affected components and links back to the filtered list', function () {
    $group = ComponentGroup::factory()->create(['name' => 'Core services']);
    $api = Component::factory()->for($group, 'group')->create(['name' => 'Public API']);
    $website = Component::factory()->create(['name' => 'Public website']);
    $privateGroup = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);
    $privateComponent = Component::factory()->for($privateGroup, 'group')->create(['name' => 'Private component']);

    $incident = Incident::factory()->create(['name' => 'API errors', 'occurred_at' => now()->subDays(20)]);
    $incident->components()->attach($api, ['component_status' => ComponentStatusEnum::partial_outage]);
    $incident->components()->attach($website, ['component_status' => ComponentStatusEnum::performance_issues]);
    $incident->components()->attach($privateComponent, ['component_status' => ComponentStatusEnum::major_outage]);
    $incident->updates()->save(Update::factory()->make(['message' => 'Old update text', 'created_at' => now()->subDays(19)]));
    $incident->updates()->save(Update::factory()->make(['message' => 'Latest update text', 'created_at' => now()->subDays(18)]));
    Incident::factory()->create(['name' => 'Website errors'])->components()->attach($website);
    Incident::factory()->scheduled()->create(['name' => 'Scheduled incident'])->components()->attach($api);
    Incident::factory()->create(['name' => 'Members-only incident', 'visible' => ResourceVisibilityEnum::authenticated])->components()->attach($api);
    $maintenance = Schedule::factory()->published()->completed()->create(['name' => 'Completed API maintenance']);
    $maintenance->components()->attach($api, ['component_status' => ComponentStatusEnum::under_maintenance]);
    $maintenance->updates()->save(Update::factory()->make(['message' => 'Maintenance is still underway']));
    Schedule::factory()->published()->inTheFuture()->create(['name' => 'Upcoming API maintenance'])->components()->attach($api, ['component_status' => ComponentStatusEnum::under_maintenance]);

    $query = ['components' => [$api->id]];
    $historyUrl = route('cachet.status-page.history', $query);
    $detailUrl = route('cachet.status-page.incident', ['incident' => $incident, 'from' => 'history', ...$query]);

    $this->get($historyUrl)->assertOk()
        ->assertSeeInOrder(['Core services', 'Public API', 'Completed API maintenance', 'API errors', 'Latest update text'])
        ->assertSee($detailUrl)
        ->assertSee('Latest update:')
        ->assertSee('Affected components: Public API')
        ->assertSee('Reported impact: Partial outage')
        ->assertDontSee('Reported impact: Major outage')
        ->assertDontSee('Old update text')
        ->assertDontSee('Maintenance is still underway')
        ->assertDontSee('Website errors')
        ->assertDontSee('Scheduled incident')
        ->assertDontSee('Members-only incident')
        ->assertDontSee('Private component')
        ->assertDontSee('Upcoming API maintenance');

    $this->get($detailUrl)->assertOk()->assertSee($historyUrl)->assertSee('Back to history')
        ->assertSee('Public API')->assertDontSee('Private component');
    $this->get(route('cachet.status-page.history', ['components' => [$privateComponent->id]]))->assertOk()
        ->assertSee('No matching incidents or maintenance.')
        ->assertDontSee('API errors');
});

it('keeps both event types linked to page two of filtered history', function () {
    $component = Component::factory()->create();
    $incident = Incident::factory()->create(['name' => 'Older incident', 'occurred_at' => now()->subDays(31)]);
    $incident->components()->attach($component);
    $schedule = Schedule::factory()->published()->inThePast()->create(['name' => 'Older maintenance']);
    $schedule->components()->attach($component, ['component_status' => ComponentStatusEnum::under_maintenance]);
    Incident::factory()->count(20)->create()->each(fn (Incident $event) => $event->components()->attach($component));

    $query = ['components' => [$component->id], 'page' => 2];
    $history = route('cachet.status-page.history', $query);
    $incidentUrl = route('cachet.status-page.incident', ['incident' => $incident, 'from' => 'history', ...$query]);
    $scheduleUrl = route('cachet.status-page.schedule', ['schedule' => $schedule, 'from' => 'history', ...$query]);

    $this->get($history, ['X-Cachet-History' => '1'])->assertOk()
        ->assertHeader('Vary', 'X-Cachet-History')->assertDontSee('<main', escape: false)
        ->assertSeeInOrder(['Older maintenance', 'Older incident'])
        ->assertSee($incidentUrl)->assertSee($scheduleUrl);
    $this->get($incidentUrl)->assertOk()->assertSee($history)->assertSee('Back to history');
    $this->get($scheduleUrl)->assertOk()->assertSee($history)->assertSee('Back to history');
});

it('only groups history by day when a display timezone is configured', function (string $timezone, bool $grouped) {
    $settings = app(AppSettings::class);
    $settings->timezone = $timezone;
    $settings->save();
    Incident::factory()->create(['name' => 'Midnight incident', 'occurred_at' => '2025-01-02 00:30:00']);

    $response = $this->get(route('cachet.status-page.history'))->assertOk()->assertSee('Midnight incident');
    $heading = '<time datetime="2025-01-01">';

    if ($grouped) {
        $response->assertSee($heading, escape: false)->assertSee('>4:30 PM PST</time>', escape: false);
    } else {
        $response->assertDontSee('<time datetime="2025-01-02">', escape: false);
    }
})->with([['America/Los_Angeles', true], ['-', false]]);
