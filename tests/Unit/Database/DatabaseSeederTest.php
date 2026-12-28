<?php

use Cachet\Database\Seeders\DatabaseSeeder;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;

it('assigns affected components to the demo maintenance schedules', function () {
    $this->freezeSecond();
    $this->seed(DatabaseSeeder::class);

    $apiMaintenance = Schedule::query()
        ->where('name', 'API upgrade')
        ->firstOrFail();
    $databaseUpgrade = Schedule::query()
        ->where('name', 'Dashboard database upgrade')
        ->firstOrFail();

    expect($apiMaintenance->components)
        ->toHaveCount(1)
        ->first()->name->toBe('API')
        ->and($apiMaintenance->updates->sole()->updated_at)->toBeLessThanOrEqual(now())
        ->and($apiMaintenance->components->first()->pivot->component_status)
        ->toBe(ComponentStatusEnum::performance_issues)
        ->and($databaseUpgrade->components)
        ->toHaveCount(1)
        ->first()->name->toBe('Dashboard')
        ->and($databaseUpgrade->components->first()->pivot->component_status)
        ->toBe(ComponentStatusEnum::partial_outage);
});

it('ends each resolved demo incident when the fix was announced', function () {
    $this->seed(DatabaseSeeder::class);

    $incidents = Incident::where('status', IncidentStatusEnum::fixed)->get();

    expect($incidents)->not->toBeEmpty();
    foreach ($incidents as $incident) {
        expect($incident->components)->not->toBeEmpty()
            ->and($incident->status_changed_at)->toBeGreaterThan($incident->occurred_at)
            ->toEqual($incident->updates->firstWhere('status', IncidentStatusEnum::fixed)->created_at);
    }
});

it('seeds a public incident for delayed dashboard exports', function () {
    $this->seed(DatabaseSeeder::class);

    $incident = Incident::query()
        ->where('name', 'Delayed project exports')
        ->firstOrFail();

    expect($incident)
        ->status->toBe(IncidentStatusEnum::investigating)
        ->visible->toBe(ResourceVisibilityEnum::guest)
        ->and($incident->components)
        ->toHaveCount(1)
        ->first()->name->toBe('Dashboard')
        ->and($incident->components->first()->pivot->component_status)
        ->toBe(ComponentStatusEnum::performance_issues);
});
