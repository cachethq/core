<?php

use Cachet\Actions\Webhook\DispatchWebhooks;
use Cachet\Enums\WebhookEventEnum;
use Cachet\Events\Components\ComponentCreated;
use Cachet\Filament\Resources\Incidents\IncidentResource;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Models\WebhookSubscription;
use Illuminate\Support\Facades\Queue;
use Spatie\WebhookServer\CallWebhookJob;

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
                && $job->payload['body']['updates'][0]['message'] === 'Public update'
                && ! str_contains(json_encode($job->payload), 'private_note')
                && ! str_contains(json_encode($job->payload), 'Internal ticket SEC-482');
        });
    }

    expect($record->private_note)->toBe('Internal ticket SEC-482');
});
