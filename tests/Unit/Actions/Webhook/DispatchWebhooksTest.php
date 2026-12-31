<?php

use Cachet\Actions\Webhook\DispatchWebhooks;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\WebhookEventEnum;
use Cachet\Events\Components\ComponentCreated;
use Cachet\Filament\Resources\Incidents\IncidentResource;
use Cachet\Filament\Resources\Incidents\Pages\CreateIncident;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Models\Metric;
use Cachet\Models\Schedule;
use Cachet\Models\WebhookSubscription;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Spatie\WebhookServer\CallWebhookJob;
use Workbench\App\User;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Queue::fake();
});

it('dispatches matching webhook subscriptions with the event payload', function () {
    $component = Component::factory()->create();

    $matching = WebhookSubscription::factory()
        ->selectedEvents([WebhookEventEnum::component_created])
        ->create();

    WebhookSubscription::factory()
        ->selectedEvents([WebhookEventEnum::component_updated])
        ->create();

    app(DispatchWebhooks::class)->handle(new ComponentCreated($component));

    Queue::assertPushed(CallWebhookJob::class, function (CallWebhookJob $job) use ($component, $matching): bool {
        return $job->webhookUrl === $matching->url
            && $job->payload === [
                'event' => WebhookEventEnum::component_created->value,
                'body' => $component->toArray(),
            ]
            && $job->meta === [
                'subscription_id' => $matching->id,
                'event' => WebhookEventEnum::component_created->value,
            ];
    });

    Queue::assertPushed(CallWebhookJob::class, 1);
});

it('dispatches subscriptions configured for all events', function () {
    WebhookSubscription::factory()->allEvents()->create();

    Component::factory()->create();

    Queue::assertPushed(CallWebhookJob::class, 1);
});

it('sends one creation webhook per metric point without the parent metric or internal total', function () {
    Sanctum::actingAs(User::factory()->create(), ['metric-points.manage']);
    $metric = Metric::factory()->create();
    WebhookSubscription::factory()->selectedEvents([WebhookEventEnum::metric_point_created])->create();

    foreach ([10, 7] as $value) {
        $this->postJson("/status/api/metrics/{$metric->id}/points", [
            'value' => $value,
            'timestamp' => '2026-01-01 12:00:00',
        ])->assertCreated();
    }

    expect(Queue::pushed(CallWebhookJob::class)->sole()->payload['body'])
        ->toMatchArray(['metric_id' => $metric->id, 'value' => 10, 'counter' => 1])
        ->not->toHaveKey('metric')
        ->not->toHaveKey('sum_value');
});

it('includes saved component impacts in the incident creation webhook', function (string $source) {
    [$api, $web] = Component::factory(2)->create();
    WebhookSubscription::factory()->selectedEvents([WebhookEventEnum::incident_created])->create();
    $user = User::factory()->create(['is_admin' => true]);
    $incident = ['name' => 'Outage', 'message' => 'Investigating', 'status' => IncidentStatusEnum::investigating->value];

    if ($source === 'dashboard') {
        Filament::setCurrentPanel(Filament::getPanel('cachet'));
        $this->actingAs($user);
        livewire(CreateIncident::class)
            ->fillForm($incident + [
                'private_note' => 'Internal ticket',
                'incidentComponents' => [
                    ['component_id' => $api->id, 'component_status' => ComponentStatusEnum::major_outage->value],
                    ['component_id' => $web->id, 'component_status' => ComponentStatusEnum::partial_outage->value],
                ],
            ])->call('create')->assertHasNoFormErrors();
    } else {
        Sanctum::actingAs($user, ['incidents.manage']);
        $this->postJson('/status/api/incidents', $incident + [
            'components' => [
                ['id' => $api->id, 'status' => ComponentStatusEnum::major_outage->value],
                ['id' => $web->id, 'status' => ComponentStatusEnum::partial_outage->value],
            ],
        ])->assertCreated();
    }

    $body = Queue::pushed(CallWebhookJob::class)->sole()->payload['body'];
    expect($body)->not->toHaveKey('private_note')
        ->and($body['affected_components'])->toEqualCanonicalizing([
            ['id' => $api->id, 'name' => $api->name, 'status' => ComponentStatusEnum::major_outage->value],
            ['id' => $web->id, 'name' => $web->name, 'status' => ComponentStatusEnum::partial_outage->value],
        ]);
})->with(['dashboard', 'api']);

it('reports changed and omitted components in the incident update webhook', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.manage']);
    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::investigating]);
    [$api, $web] = Component::factory(2)->create();
    $incident->components()->attach([
        $api->id => ['component_status' => ComponentStatusEnum::major_outage],
        $web->id => ['component_status' => ComponentStatusEnum::partial_outage],
    ]);
    WebhookSubscription::factory()->selectedEvents([WebhookEventEnum::incident_updated])->create();

    $this->postJson("/status/api/incidents/{$incident->id}/updates", [
        'status' => IncidentStatusEnum::identified->value,
        'message' => 'The API is recovering.',
        'components' => [
            ['id' => $api->id, 'status' => ComponentStatusEnum::performance_issues->value],
        ],
    ])->assertCreated();

    $body = Queue::pushed(CallWebhookJob::class)->sole()->payload['body'];
    expect($body['affected_components'])->toEqualCanonicalizing([
        ['id' => $api->id, 'name' => $api->name, 'status' => ComponentStatusEnum::performance_issues->value],
        ['id' => $web->id, 'name' => $web->name, 'status' => ComponentStatusEnum::partial_outage->value],
    ]);
});

it('does not queue a webhook for a rolled back incident', function () {
    WebhookSubscription::factory()->selectedEvents([WebhookEventEnum::incident_created])->create();

    DB::beginTransaction();
    Incident::factory()->create();
    DB::rollBack();

    Queue::assertNotPushed(CallWebhookJob::class);
});

it('dispatches schedule lifecycle webhooks to the matching subscriptions', function () {
    $subscriptions = collect(['schedule_created', 'schedule_updated', 'schedule_deleted'])
        ->mapWithKeys(fn (string $event) => [
            $event => WebhookSubscription::factory()->selectedEvents([$event])->create(),
        ]);

    $schedule = Schedule::factory()->create([
        'name' => 'Database maintenance',
        'scheduled_at' => '2027-01-14 09:00:00',
        'completed_at' => '2027-01-14 11:00:00',
    ]);
    $schedule->update(['name' => 'Extended database maintenance', 'completed_at' => '2027-01-14 12:00:00']);
    $schedule->delete();

    Queue::assertPushed(CallWebhookJob::class, 3);

    foreach ([
        'schedule_created' => ['Database maintenance', '2027-01-14T11:00:00.000000Z'],
        'schedule_updated' => ['Extended database maintenance', '2027-01-14T12:00:00.000000Z'],
        'schedule_deleted' => ['Extended database maintenance', '2027-01-14T12:00:00.000000Z'],
    ] as $event => [$name, $completedAt]) {
        Queue::assertPushed(CallWebhookJob::class, function (CallWebhookJob $job) use ($subscriptions, $schedule, $event, $name, $completedAt): bool {
            return $job->webhookUrl === $subscriptions[$event]->url
                && $job->payload['event'] === $event
                && $job->payload['body']['id'] === $schedule->id
                && $job->payload['body']['name'] === $name
                && $job->payload['body']['scheduled_at'] === '2027-01-14T09:00:00.000000Z'
                && $job->payload['body']['completed_at'] === $completedAt;
        });
    }
});

it('does not dispatch when no subscriptions match the event', function () {
    WebhookSubscription::factory()
        ->selectedEvents([WebhookEventEnum::component_updated])
        ->create();

    app(DispatchWebhooks::class)->handle(new ComponentCreated(Component::factory()->create()));

    Queue::assertNothingPushed();
});

it('redacts private notes from queued dashboard incident webhooks', function () {
    $incident = Incident::factory()->create(['private_note' => 'Internal ticket SEC-482']);
    $incident->updates()->create(['message' => 'Public update']);

    WebhookSubscription::factory()
        ->selectedEvents([WebhookEventEnum::incident_updated, WebhookEventEnum::incident_deleted])
        ->create();

    $record = IncidentResource::getEloquentQuery()->findOrFail($incident->id);
    $record->update(['name' => 'Updated public name']);
    $record->delete();

    Queue::assertPushed(CallWebhookJob::class, 2);

    foreach ([WebhookEventEnum::incident_updated, WebhookEventEnum::incident_deleted] as $event) {
        Queue::assertPushed(CallWebhookJob::class, function (CallWebhookJob $job) use ($event): bool {
            return $job->payload['event'] === $event->value
                && $job->payload['body']['name'] === 'Updated public name'
                && $job->payload['body']['affected_components'] === []
                && $job->payload['body']['updates'][0]['message'] === 'Public update'
                && ! str_contains(json_encode($job->payload), 'private_note')
                && ! str_contains(json_encode($job->payload), 'Internal ticket SEC-482');
        });
    }

    expect($record->private_note)->toBe('Internal ticket SEC-482');
});
