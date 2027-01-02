<?php

namespace Cachet\Filament\Pages;

use Cachet\Filament\Widgets\Components;
use Cachet\Filament\Widgets\Feed;
use Cachet\Filament\Widgets\OpenIncidents;
use Cachet\Filament\Widgets\Overview;
use Cachet\Filament\Widgets\Support;
use Cachet\Filament\Widgets\SystemHealth;
use Cachet\Filament\Widgets\UpcomingMaintenance;
use Cachet\Plugins\PluginDashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = 'cachet-dashboard';

    #[Unexposed]
    public static function getNavigationItems(): array
    {
        return [...parent::getNavigationItems(), ...app(PluginDashboard::class)->navigationItems()];
    }

    /**
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        $widgets = [
            SystemHealth::class,
            Overview::class,
            OpenIncidents::class,
            UpcomingMaintenance::class,
            Components::class,
            Feed::class,
            Support::class,
        ];

        if (! config('cachet.feed.enabled', true)) {
            $widgets = array_values(array_diff($widgets, [Feed::class]));
        }

        return $widgets;
    }
}
