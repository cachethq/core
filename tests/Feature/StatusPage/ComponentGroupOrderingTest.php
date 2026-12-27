<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ResourceOrderColumnEnum;
use Cachet\Enums\ResourceOrderDirectionEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;

function orderingGroup(ResourceOrderColumnEnum $column, ?ResourceOrderDirectionEnum $direction = ResourceOrderDirectionEnum::Asc): ComponentGroup
{
    return ComponentGroup::factory()
        ->orderedBy($column, $direction)
        ->create(['visible' => ResourceVisibilityEnum::guest]);
}

it('orders components by name in the configured direction', function (string $view, ResourceOrderDirectionEnum $direction, array $expected) {
    $group = orderingGroup(ResourceOrderColumnEnum::Name, $direction);

    Component::factory()->for($group, 'group')->create(['name' => 'CharlieSvc', 'order' => 1]);
    Component::factory()->for($group, 'group')->create(['name' => 'AlphaSvc', 'order' => 2]);
    Component::factory()->for($group, 'group')->create(['name' => 'BravoSvc', 'order' => 3]);

    $this->blade($view)->assertSeeTextInOrder($expected);
})->with([
    'list ascending' => ['<x-cachet::component-groups />', ResourceOrderDirectionEnum::Asc, ['AlphaSvc', 'BravoSvc', 'CharlieSvc']],
    'charts descending' => ['<x-cachet::system-status />', ResourceOrderDirectionEnum::Desc, ['CharlieSvc', 'BravoSvc', 'AlphaSvc']],
]);

it('orders components by the severity including incident impact', function (string $view) {
    $group = orderingGroup(ResourceOrderColumnEnum::Status, ResourceOrderDirectionEnum::Asc);

    $affected = Component::factory()->for($group, 'group')->create(['name' => 'OutageSvc', 'status' => ComponentStatusEnum::operational]);
    Component::factory()->for($group, 'group')->create(['name' => 'SlowSvc', 'status' => ComponentStatusEnum::performance_issues, 'order' => 1]);
    Incident::factory()->create()->components()->attach($affected, ['component_status' => ComponentStatusEnum::major_outage->value]);

    $this->blade($view)->assertSeeTextInOrder(['SlowSvc', 'OutageSvc']);
})->with(['<x-cachet::component-groups />', '<x-cachet::system-status />']);

it('preserves manual positions for groups with stale or missing sort settings', function (string $view) {
    $group = orderingGroup(ResourceOrderColumnEnum::Manual, null);
    ComponentGroup::whereKey($group)->update(['order_direction' => 'desc']);
    Component::factory()->for($group, 'group')->create(['name' => 'SecondSvc', 'order' => 1]);
    Component::factory()->for($group, 'group')->create(['name' => 'FirstSvc', 'order' => 0]);

    $unset = ComponentGroup::factory()->create(['order_column' => null]);
    Component::factory()->for($unset, 'group')->create(['name' => 'OutageSvc', 'order' => 0, 'status' => ComponentStatusEnum::major_outage]);
    Component::factory()->for($unset, 'group')->create(['name' => 'OkaySvc', 'order' => 1, 'status' => ComponentStatusEnum::operational]);

    $this->blade($view)
        ->assertSeeTextInOrder(['FirstSvc', 'SecondSvc'])
        ->assertSeeTextInOrder(['OutageSvc', 'OkaySvc']);
})->with(['<x-cachet::component-groups />', '<x-cachet::system-status />']);
