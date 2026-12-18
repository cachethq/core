<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Mcp\CachetServer;
use Cachet\Mcp\Tools\Components\GetComponent;
use Cachet\Mcp\Tools\Incidents\CreateIncident;
use Cachet\Mcp\Tools\Incidents\DeleteIncident;
use Cachet\Mcp\Tools\Incidents\GetIncident;
use Cachet\Mcp\Tools\Incidents\ListIncidents;
use Cachet\Mcp\Tools\Incidents\UpdateIncident;
use Cachet\Mcp\Tools\IncidentTemplates\CreateIncidentTemplate;
use Cachet\Mcp\Tools\IncidentTemplates\DeleteIncidentTemplate;
use Cachet\Mcp\Tools\IncidentTemplates\ListIncidentTemplates;
use Cachet\Mcp\Tools\IncidentTemplates\UpdateIncidentTemplate;
use Cachet\Mcp\Tools\IncidentUpdates\DeleteIncidentUpdate;
use Cachet\Mcp\Tools\IncidentUpdates\EditIncidentUpdate;
use Cachet\Mcp\Tools\IncidentUpdates\RecordIncidentUpdate;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;
use Cachet\Models\IncidentTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Sanctum\Sanctum;
use Workbench\App\User;

use function Pest\Laravel\assertDatabaseHas;

it('lists incidents for guests', function () {
    Incident::factory(3)->create();

    CachetServer::tool(ListIncidents::class)
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->has('data', 3)->etc());
});

it('filters incidents by status', function () {
    Incident::factory()->create(['status' => IncidentStatusEnum::investigating]);
    Incident::factory()->create(['status' => IncidentStatusEnum::fixed]);

    CachetServer::tool(ListIncidents::class, ['status' => IncidentStatusEnum::fixed->value])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->has('data', 1)->etc());
});

it('gets an incident with its updates and components', function () {
    $incident = Incident::factory()->create(['name' => 'Database Outage']);
    $incident->syncTags(['Database']);
    $incident->components()->attach(Component::factory(2)->create());
    $incident->updates()->create(['status' => IncidentStatusEnum::watching, 'message' => 'Monitoring the fix.']);

    Model::preventLazyLoading();

    try {
        CachetServer::tool(GetIncident::class, ['id' => $incident->id])
            ->assertOk()
            ->assertSee('Database Outage')
            ->assertSee('Monitoring the fix.');
    } finally {
        Model::preventLazyLoading(false);
    }
});

it('returns an error for an unknown incident', function () {
    CachetServer::tool(GetIncident::class, ['id' => 999])
        ->assertHasErrors(['Incident [999] not found.']);
});

it('hides incident write tools from guests', function () {
    CachetServer::tool(CreateIncident::class, [
        'name' => 'Incident',
        'status' => IncidentStatusEnum::investigating->value,
        'message' => 'Something broke.',
    ])->assertHasErrors();
});

it('creates an incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'API Slowdown',
        'status' => IncidentStatusEnum::investigating->value,
        'message' => 'We are investigating API latency.',
    ])->assertOk()->assertSee('API Slowdown');

    assertDatabaseHas('incidents', ['name' => 'API Slowdown']);
});

it('ignores a private note when creating an incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['*']);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'API Slowdown',
        'status' => IncidentStatusEnum::investigating->value,
        'message' => 'We are investigating API latency.',
        'private_note' => 'Internal ticket SEC-482',
    ])->assertOk()->assertDontSee('Internal ticket SEC-482');

    expect(Incident::query()->firstWhere('name', 'API Slowdown')->private_note)->toBeNull();
});

it('creates an incident and updates the affected components', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational]);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'API Outage',
        'status' => IncidentStatusEnum::identified->value,
        'message' => 'The API is down.',
        'components' => [
            ['id' => $component->id, 'status' => ComponentStatusEnum::major_outage->value],
        ],
    ])->assertOk();

    $incident = Incident::query()->firstWhere('name', 'API Outage');

    expect($incident->incidentComponents()->first())
        ->component_id->toBe($component->id)
        ->component_status->toBe(ComponentStatusEnum::major_outage);
});

it('creates an incident from a template', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    IncidentTemplate::factory()->create([
        'slug' => 'server-fire',
        'template' => 'The server is on fire.',
    ]);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'Fire',
        'status' => IncidentStatusEnum::investigating->value,
        'template' => 'server-fire',
    ])->assertOk()->assertSee('The server is on fire.');
});

it('requires a message or template when creating an incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'Incident',
        'status' => IncidentStatusEnum::investigating->value,
    ])->assertHasErrors();
});

it('updates an incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    $incident = Incident::factory()->create(['stickied' => false]);

    CachetServer::tool(UpdateIncident::class, [
        'id' => $incident->id,
        'stickied' => true,
        'tags' => ['Database'],
    ])->assertOk();

    expect($incident->fresh()->stickied)->toBeTrue();
    expect($incident->fresh()->tags->pluck('name')->all())->toBe(['Database']);
});

it('deletes an incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.delete']);

    $incident = Incident::factory()->create();

    CachetServer::tool(DeleteIncident::class, ['id' => $incident->id])
        ->assertOk();

    expect(Incident::query()->find($incident->id))->toBeNull();
});

it('records an incident update', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.manage']);

    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::investigating]);

    CachetServer::tool(RecordIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'status' => IncidentStatusEnum::identified->value,
        'message' => 'We found the problem.',
    ])->assertOk()->assertSee('We found the problem.');

    expect($incident->updates()->count())->toBe(1);
});

it('resolves the incident but keeps the impact it recorded when a fixed update lands', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.manage']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::major_outage]);
    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::identified]);
    $incident->components()->attach($component->id, ['component_status' => ComponentStatusEnum::major_outage]);

    CachetServer::tool(RecordIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'status' => IncidentStatusEnum::fixed->value,
        'message' => 'The problem is resolved.',
    ])->assertOk();

    expect($incident->fresh()->status)->toBe(IncidentStatusEnum::fixed)
        ->and($incident->incidentComponents()->first()->component_status)->toBe(ComponentStatusEnum::major_outage);
});

it('edits an incident update', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.manage']);

    $incident = Incident::factory()->create();
    $update = $incident->updates()->create(['status' => IncidentStatusEnum::watching, 'message' => 'Old message.']);

    CachetServer::tool(EditIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'update_id' => $update->id,
        'message' => 'New message.',
    ])->assertOk();

    expect($update->fresh()->message)->toBe('New message.');
});

it('deletes an incident update', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.delete']);

    $incident = Incident::factory()->create();
    $update = $incident->updates()->create(['status' => IncidentStatusEnum::watching, 'message' => 'Message.']);

    CachetServer::tool(DeleteIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'update_id' => $update->id,
    ])->assertOk();

    expect($incident->updates()->count())->toBe(0);
});

it('scopes incident updates to the incident', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-updates.manage']);

    $incident = Incident::factory()->create();
    $other = Incident::factory()->create();
    $update = $other->updates()->create(['status' => IncidentStatusEnum::watching, 'message' => 'Message.']);

    CachetServer::tool(EditIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'update_id' => $update->id,
        'message' => 'Hijacked.',
    ])->assertHasErrors(["Update [{$update->id}] not found on incident [{$incident->id}]."]);
});

it('lists incident templates', function () {
    IncidentTemplate::factory()->create(['name' => 'Standard Outage']);

    CachetServer::tool(ListIncidentTemplates::class)
        ->assertOk()
        ->assertSee('Standard Outage');
});

it('creates an incident template', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-templates.manage']);

    CachetServer::tool(CreateIncidentTemplate::class, [
        'name' => 'Third Party Outage',
        'template' => 'A third party provider is having issues.',
    ])->assertOk();

    assertDatabaseHas('incident_templates', ['slug' => 'third-party-outage']);
});

it('updates an incident template', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-templates.manage']);

    $template = IncidentTemplate::factory()->create();

    CachetServer::tool(UpdateIncidentTemplate::class, [
        'id' => $template->id,
        'template' => 'Updated body.',
    ])->assertOk();

    expect($template->fresh()->template)->toBe('Updated body.');
});

it('deletes an incident template', function () {
    Sanctum::actingAs(User::factory()->create(), ['incident-templates.delete']);

    $template = IncidentTemplate::factory()->create();

    CachetServer::tool(DeleteIncidentTemplate::class, ['id' => $template->id])
        ->assertOk();

    expect(IncidentTemplate::query()->find($template->id))->toBeNull();
});

it('hides restricted incidents from guests', function () {
    Incident::factory()->create(['name' => 'Public Incident', 'visible' => ResourceVisibilityEnum::guest]);
    Incident::factory()->create(['name' => 'Internal Incident', 'visible' => ResourceVisibilityEnum::authenticated]);
    Incident::factory()->create(['name' => 'Hidden Incident', 'visible' => ResourceVisibilityEnum::hidden]);

    CachetServer::tool(ListIncidents::class)
        ->assertOk()
        ->assertSee('Public Incident')
        ->assertDontSee('Internal Incident')
        ->assertDontSee('Hidden Incident');
});

it('shows authenticated-only incidents to authenticated callers but never hidden ones', function () {
    Sanctum::actingAs(User::factory()->create());

    Incident::factory()->create(['name' => 'Internal Incident', 'visible' => ResourceVisibilityEnum::authenticated]);
    Incident::factory()->create(['name' => 'Hidden Incident', 'visible' => ResourceVisibilityEnum::hidden]);

    CachetServer::tool(ListIncidents::class)
        ->assertOk()
        ->assertSee('Internal Incident')
        ->assertDontSee('Hidden Incident');
});

it('does not reveal restricted incidents to guests by id', function () {
    $incident = Incident::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);

    CachetServer::tool(GetIncident::class, ['id' => $incident->id])
        ->assertHasErrors(["Incident [{$incident->id}] not found."]);
});

it('reveals authenticated-only incidents by id to authenticated callers', function () {
    Sanctum::actingAs(User::factory()->create());

    $incident = Incident::factory()->create(['name' => 'Internal Incident', 'visible' => ResourceVisibilityEnum::authenticated]);

    CachetServer::tool(GetIncident::class, ['id' => $incident->id])
        ->assertOk()
        ->assertSee('Internal Incident');
});

it('does not reveal components in hidden groups through incidents', function () {
    $group = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::hidden]);
    $component = Component::factory()->for($group, 'group')->create(['name' => 'Hidden Component']);
    $incident = Incident::factory()->create();
    $incident->components()->attach($component, ['component_status' => ComponentStatusEnum::major_outage]);

    CachetServer::tool(GetIncident::class, ['id' => $incident->id])
        ->assertOk()
        ->assertDontSee('Hidden Component');
});

it('overlays the displayed component status while an incident is unresolved', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational]);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'API Outage',
        'status' => IncidentStatusEnum::identified->value,
        'message' => 'The API is down.',
        'visible' => true,
        'components' => [
            ['id' => $component->id, 'status' => ComponentStatusEnum::major_outage->value],
        ],
    ])->assertOk();

    CachetServer::tool(GetComponent::class, ['id' => $component->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('data.status.name', 'operational')
            ->where('data.latest_status.name', 'major_outage')
            ->etc());
});

it('keeps an incident nobody can see out of the displayed component status', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational]);

    CachetServer::tool(CreateIncident::class, [
        'name' => 'Internal Outage',
        'status' => IncidentStatusEnum::identified->value,
        'message' => 'The API is down.',
        'visible' => false,
        'components' => [
            ['id' => $component->id, 'status' => ComponentStatusEnum::major_outage->value],
        ],
    ])->assertOk();

    CachetServer::tool(GetComponent::class, ['id' => $component->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('data.status.name', 'operational')
            ->where('data.latest_status.name', 'operational')
            ->etc());
});

it('restores the displayed component status when the incident is fixed', function () {
    Sanctum::actingAs(User::factory()->create(), ['incidents.manage', 'incident-updates.manage']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational]);
    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::identified]);
    $incident->components()->attach($component->id, ['component_status' => ComponentStatusEnum::major_outage]);

    CachetServer::tool(RecordIncidentUpdate::class, [
        'incident_id' => $incident->id,
        'status' => IncidentStatusEnum::fixed->value,
        'message' => 'The problem is resolved.',
    ])->assertOk();

    CachetServer::tool(GetComponent::class, ['id' => $component->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('data.status.name', 'operational')
            ->where('data.latest_status.name', 'operational')
            ->etc());
});
