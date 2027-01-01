<?php

namespace Cachet\Tests\Fixtures\Plugins;

use Cachet\Plugin\Dashboard;
use Cachet\Plugin\HasDashboards;
use Cachet\Plugin\HasHomeWidgets;
use Cachet\Plugin\HasResources;
use Cachet\Plugin\Page;
use Cachet\Plugin\Resource;
use Cachet\Plugin\UI\Column;
use Cachet\Plugin\UI\Field;
use Cachet\Plugin\UI\Form;
use Cachet\Plugin\UI\Table;
use Cachet\Plugin\Widget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class Monitoring implements HasDashboards, HasHomeWidgets, HasResources
{
    public function id(): string
    {
        return 'monitoring';
    }

    public function pages(): array
    {
        return [new Page('events', 'monitoring.title', 'integrations', 'monitoring::events', 'view-monitoring', [
            'preview' => self::class,
            'save' => self::class,
        ], [
            new Form('payload', 'preview', 'Preview', [Field::textarea('name', 'Service')], transient: true),
            new Form('rule', 'save', 'Save', [Field::text('name', 'Name')]),
        ])];
    }

    public function dashboards(): array
    {
        return [new Dashboard(
            new Page('stats', 'Statistics', 'integrations', 'monitoring::stats', 'view-monitoring'),
            [
                new Widget('count', 'Event count', 'monitoring::count'),
                new Widget('private', 'Private data', 'monitoring::private', 'private-monitoring'),
            ],
        )];
    }

    public function homeWidgets(): array
    {
        return [
            new Widget('count', 'Recent events', 'monitoring::count', 'view-monitoring'),
            new Widget('private', 'Private data', 'monitoring::private', 'private-monitoring'),
        ];
    }

    public function resources(): array
    {
        return [new Resource(
            new Page('rules', 'Rules', 'settings', 'monitoring::rules', 'view-monitoring'),
            new Table('history', [Column::text('name', 'Service'), Column::tags('labels', 'Labels')]),
        )];
    }

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['values.name' => 'required']);

        return response()->json(['handled' => $request->route('action')]);
    }
}
