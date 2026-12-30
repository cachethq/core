<?php

use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;
use Cachet\Models\IncidentTemplate;
use Cachet\Models\Metric;
use Cachet\Models\MetricPoint;
use Cachet\Models\Schedule;
use Cachet\Models\Subscriber;
use Laravel\Sanctum\Sanctum;
use Workbench\App\User;

use function Pest\Laravel\getJson;

/**
 * Every time-related API field carries `human`, `string` and `timestamp`,
 * where `timestamp` is the Unix timestamp of the same moment as `string`.
 */
it('adds a Unix timestamp to time-related incident fields', function () {
    $incident = Incident::factory()->create([
        'occurred_at' => '2026-12-20 09:00:50',
    ]);

    $response = getJson('/status/api/incidents/'.$incident->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.occurred.string', '2026-12-20 09:00:50');
    $response->assertJsonPath(
        'data.attributes.occurred.timestamp',
        $incident->occurred_at->getTimestamp(),
    );
    $response->assertJsonPath('data.attributes.created.timestamp', $incident->created_at->getTimestamp());
    $response->assertJsonPath('data.attributes.updated.timestamp', $incident->updated_at->getTimestamp());
    $response->assertJsonStructure([
        'data' => [
            'attributes' => [
                'occurred' => ['human', 'string', 'timestamp'],
                'published' => ['human', 'string', 'timestamp'],
                'created' => ['human', 'string', 'timestamp'],
                'updated' => ['human', 'string', 'timestamp'],
            ],
        ],
    ]);
});

it('keeps a timestamp key null when the date is not set', function () {
    $schedule = Schedule::factory()->create(['completed_at' => null]);

    $response = getJson('/status/api/schedules/'.$schedule->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.completed.string', null);
    $response->assertJsonPath('data.attributes.completed.timestamp', null);
});

it('adds a Unix timestamp to the scheduled time of a schedule', function () {
    $schedule = Schedule::factory()->create(['scheduled_at' => '2026-12-21 10:00:00']);

    $response = getJson('/status/api/schedules/'.$schedule->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.scheduled.timestamp', $schedule->scheduled_at->getTimestamp());
});

it('adds a Unix timestamp to the created time of a component', function () {
    $component = Component::factory()->create();

    $response = getJson('/status/api/components/'.$component->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.created.timestamp', $component->created_at->getTimestamp());
});

it('adds a Unix timestamp to the created time of a component group', function () {
    $group = ComponentGroup::factory()->create();

    $response = getJson('/status/api/component-groups/'.$group->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.created.timestamp', $group->created_at->getTimestamp());
});

it('adds a Unix timestamp to the created time of a metric and its points', function () {
    $metric = Metric::factory()->create();
    $point = MetricPoint::factory()->create(['metric_id' => $metric->id]);

    $metricResponse = getJson('/status/api/metrics/'.$metric->id);
    $metricResponse->assertOk();
    $metricResponse->assertJsonPath('data.attributes.created.timestamp', $metric->created_at->getTimestamp());

    $pointResponse = getJson('/status/api/metrics/'.$metric->id.'/points/'.$point->id);
    $pointResponse->assertOk();
    $pointResponse->assertJsonPath('data.attributes.created.timestamp', $point->created_at->getTimestamp());
});

it('adds a Unix timestamp to the created time of an incident template', function () {
    $template = IncidentTemplate::factory()->create();

    $response = getJson('/status/api/incident-templates/'.$template->id);

    $response->assertOk();
    $response->assertJsonPath('data.attributes.created.timestamp', $template->created_at->getTimestamp());
});

it('adds a Unix timestamp to the verified time of a subscriber', function () {
    Sanctum::actingAs(User::factory()->create(['is_admin' => true]), ['subscribers.manage']);

    $subscriber = Subscriber::factory()->create(['email_verified_at' => '2026-12-01 08:30:00']);

    $response = getJson('/status/api/subscribers/'.$subscriber->id);

    $response->assertOk();
    $response->assertJsonPath(
        'data.attributes.verified_at.timestamp',
        $subscriber->email_verified_at->getTimestamp(),
    );
});
