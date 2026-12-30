<?php

use Cachet\Actions\Update\CreateUpdate;
use Cachet\Data\Requests\IncidentUpdate\CreateIncidentUpdateRequestData;
use Cachet\Data\Requests\ScheduleUpdate\CreateScheduleUpdateRequestData;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;

it('can create an incident update', function () {
    $incident = Incident::factory()->create();

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'This is an update message.',
        'status' => IncidentStatusEnum::investigating,
    ]);

    $incidentUpdate = app(CreateUpdate::class)->handle($incident, $data);

    expect($incidentUpdate)
        ->message->toBe($data->message);
});

it('an incident\'s computed latest status equals the new status', function () {
    $incident = Incident::factory()->create([
        'status' => IncidentStatusEnum::investigating,
    ]);

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'This is an update message.',
        'status' => IncidentStatusEnum::identified,
    ]);

    $incidentUpdate = app(CreateUpdate::class)->handle($incident, $data);

    expect($incidentUpdate)
        ->message->toBe($data->message)
        ->and($incident->fresh())
        ->latestStatus->toEqual(IncidentStatusEnum::identified);
});

it('transitions parent incident status to fixed when incident update status is fixed', function () {
    $incident = Incident::factory()->create([
        'status' => IncidentStatusEnum::investigating,
    ]);

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'This issue has been fixed.',
        'status' => IncidentStatusEnum::fixed,
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->fresh())
        ->status->toEqual(IncidentStatusEnum::fixed);
});

it('moves parent incident status to any status the update carries', function () {
    $incident = Incident::factory()->create([
        'status' => IncidentStatusEnum::investigating,
    ]);

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'Still looking into this.',
        'status' => IncidentStatusEnum::identified,
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->fresh())
        ->status->toEqual(IncidentStatusEnum::identified);
});

it('keeps the impact an incident recorded when its update resolves it', function () {
    $incident = Incident::factory()->create([
        'status' => IncidentStatusEnum::investigating,
        'visible' => ResourceVisibilityEnum::guest,
    ]);

    $component = Component::factory()->create([
        'status' => ComponentStatusEnum::operational,
    ]);

    $incident->components()->attach($component->id, [
        'component_status' => ComponentStatusEnum::major_outage,
    ]);

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'This issue has been fixed.',
        'status' => IncidentStatusEnum::fixed,
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->components()->first()->pivot->component_status)
        ->toEqual(ComponentStatusEnum::major_outage)
        ->and($component->fresh()->latest_status)
        ->toEqual(ComponentStatusEnum::operational);
});

it('updates the impacted components when the update carries component statuses', function () {
    $incident = Incident::factory()->create([
        'status' => IncidentStatusEnum::investigating,
    ]);

    $component = Component::factory()->create();

    $incident->components()->attach($component->id, [
        'component_status' => ComponentStatusEnum::major_outage,
    ]);
    $incident->load('components');

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'The API is recovering.',
        'status' => IncidentStatusEnum::identified,
        'components' => [
            ['id' => $component->id, 'status' => ComponentStatusEnum::performance_issues],
        ],
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->components->sole()->pivot->component_status)
        ->toEqual(ComponentStatusEnum::performance_issues);
});

it('attaches components that are not yet impacted by the incident', function () {
    $incident = Incident::factory()->create();
    $component = Component::factory()->create();

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'A new component is impacted.',
        'status' => IncidentStatusEnum::investigating,
        'components' => [
            ['id' => $component->id, 'status' => ComponentStatusEnum::partial_outage],
        ],
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->components()->first())
        ->id->toEqual($component->id)
        ->pivot->component_status->toEqual(ComponentStatusEnum::partial_outage);
});

it('leaves the incident components untouched when the update carries none', function () {
    $incident = Incident::factory()->create();
    $component = Component::factory()->create();

    $incident->components()->attach($component->id, [
        'component_status' => ComponentStatusEnum::major_outage,
    ]);

    $data = CreateIncidentUpdateRequestData::from([
        'message' => 'Still investigating.',
        'status' => IncidentStatusEnum::investigating,
    ]);

    app(CreateUpdate::class)->handle($incident, $data);

    expect($incident->components()->first()->pivot->component_status)
        ->toEqual(ComponentStatusEnum::major_outage);
});

it('can create a schedule update', function () {
    $schedule = Schedule::factory()->create();

    $data = CreateScheduleUpdateRequestData::from([
        'message' => 'This is an update message for a schedule.',
        'status' => IncidentStatusEnum::investigating,
    ]);

    $incidentUpdate = app(CreateUpdate::class)->handle($schedule, $data);

    expect($incidentUpdate)
        ->message->toBe($data->message);
});
