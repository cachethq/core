<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('recovers missing statuses without extending outages or replacing explicit statuses', function () {
    $this->freezeSecond();
    $migration = require __DIR__.'/../../../database/migrations/2026_12_27_000001_require_incident_status.php';
    $migration->down();

    $reported = Incident::factory()->published()->create(['status' => null, 'updated_at' => now()->subDay()])->refresh();
    $existing = Incident::factory()->create(['status' => IncidentStatusEnum::watching]);
    $existing->updates()->create(['status' => IncidentStatusEnum::identified, 'message' => 'Earlier update.']);

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational, 'created_at' => now()->subDays(10)]);
    $resolved = Incident::factory()->create(['status' => null, 'created_at' => now()->subDays(5), 'occurred_at' => now()->subDays(5)]);
    $resolved->components()->attach($component, ['component_status' => ComponentStatusEnum::major_outage->value]);
    $resolved->updates()->forceCreate(['status' => IncidentStatusEnum::identified, 'message' => 'Found it.', 'created_at' => now()->subDays(4)]);
    $resolved->updates()->forceCreate(['status' => IncidentStatusEnum::fixed, 'message' => 'Fixed.', 'created_at' => now()->subDays(4)]);
    $resolved->updates()->forceCreate(['status' => null, 'message' => 'Postmortem.', 'created_at' => now()->subDays(3)]);

    $this->get(route('cachet.status-page.incident', $reported))->assertOk()->assertSeeText('Reported');
    $this->getJson('/status/api/incidents/'.$reported->id)->assertOk()->assertJsonPath('data.attributes.status.value', null);

    $migration->up();

    expect($reported->fresh())->status->toBe(IncidentStatusEnum::unknown)->updated_at->toEqual($reported->updated_at);
    expect($existing->fresh()->status)->toBe(IncidentStatusEnum::watching);
    expect($resolved->fresh()->status)->toBe(IncidentStatusEnum::fixed);
    $this->blade('<x-cachet::system-status />')->assertSee('90.00% uptime');
});

it('rejects clearing an incident status', function () {
    $incident = Incident::factory()->create();

    expect(fn () => DB::table('incidents')->where('id', $incident->id)->update(['status' => null]))
        ->toThrow(QueryException::class);
});

it('preserves legacy uptime estimates without reviving old fixed incidents on upgrade', function () {
    $this->freezeSecond();
    $recent = Incident::factory()->create(['status' => IncidentStatusEnum::fixed, 'created_at' => now()->subDays(5), 'updated_at' => now()->subDays(4)]);
    $old = Incident::factory()->create(['status' => IncidentStatusEnum::fixed, 'created_at' => now()->subYear(), 'updated_at' => now()]);
    $migration = require __DIR__.'/../../../database/migrations/2026_12_15_000001_add_status_changed_at_to_incidents.php';

    $migration->down();
    $migration->up();
    $recent->refresh()->update(['private_note' => 'Reviewed']);

    expect($recent->fresh()->status_changed_at)->toEqual(now()->subDays(4))
        ->and($old->fresh()->status_changed_at)->toBeNull();
});

/**
 * Run the backfill over whatever rows are present.
 */
function backfillIncidentStatuses(): void
{
    $migration = require __DIR__.'/../../../database/migrations/2026_07_25_000003_backfill_incident_status_from_updates.php';

    $migration->up();
}

/**
 * Write a status straight to the column, as the pre-canonical code would have left it.
 */
function staleIncident(IncidentStatusEnum $status): Incident
{
    $incident = Incident::factory()->create();

    DB::table('incidents')->where('id', $incident->id)->update(['status' => $status->value]);

    return $incident->refresh();
}

it('aligns an incident with its newest status-bearing update', function () {
    $incident = staleIncident(IncidentStatusEnum::investigating);

    $incident->updates()->create(['status' => IncidentStatusEnum::identified, 'message' => 'Found it.']);
    $incident->updates()->create(['status' => IncidentStatusEnum::watching, 'message' => 'Monitoring.']);

    backfillIncidentStatuses();

    expect($incident->fresh()->status)->toBe(IncidentStatusEnum::watching);
});

it('leaves an incident with no status-bearing updates alone', function () {
    $incident = staleIncident(IncidentStatusEnum::investigating);

    $incident->updates()->create(['status' => null, 'message' => 'A note.']);

    backfillIncidentStatuses();

    expect($incident->fresh()->status)->toBe(IncidentStatusEnum::investigating);
});

it('does not disturb the timestamps of the incidents it aligns', function () {
    $incident = staleIncident(IncidentStatusEnum::investigating);

    $incident->updates()->create(['status' => IncidentStatusEnum::fixed, 'message' => 'Done.']);

    $updatedAt = $incident->fresh()->updated_at;

    backfillIncidentStatuses();

    expect($incident->fresh())
        ->status->toBe(IncidentStatusEnum::fixed)
        ->updated_at->toEqual($updatedAt);
});

it('backfills many incidents at once', function () {
    $incidents = collect([IncidentStatusEnum::identified, IncidentStatusEnum::watching, IncidentStatusEnum::fixed])
        ->map(function (IncidentStatusEnum $status) {
            $incident = staleIncident(IncidentStatusEnum::investigating);
            $incident->updates()->create(['status' => $status, 'message' => 'Update.']);

            return [$incident, $status];
        });

    backfillIncidentStatuses();

    $incidents->each(fn (array $pair) => expect($pair[0]->fresh()->status)->toBe($pair[1]));
});
