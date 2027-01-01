<?php

namespace Cachet\Plugins;

use Cachet\Cachet;
use Cachet\Filament\Pages\Dashboard as Home;
use Cachet\Http\Controllers\PluginDashboardController;
use Cachet\Plugin\Capability;
use Cachet\Plugin\Dashboard;
use Cachet\Plugin\Definitions;
use Cachet\Plugin\Page;
use Cachet\Plugin\Resource as PluginResource;
use Cachet\Plugin\Widget;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

use function Filament\Support\original_request;

final class PluginDashboard
{
    public function __construct(private readonly PluginManager $plugins) {}

    /** Resolve plugin definitions at request time, never while caching routes. */
    public static function configure(Panel $panel): void
    {
        $panel->authenticatedRoutes(static function (): void {
            Route::get('plugins/{plugin}/{page}', [PluginDashboardController::class, 'show'])->name('plugins.show');
            Route::post('plugins/{plugin}/{page}/actions/{action}', [PluginDashboardController::class, 'action'])->name('plugins.action');
        })->renderHook(PanelsRenderHook::PAGE_END, static fn (): View => view('cachet::filament.plugins.widgets', [
            'widgets' => app(self::class)->homeWidgets(),
        ]), scopes: Home::class);
    }

    /** @return list<NavigationItem> */
    public function navigationItems(): array
    {
        $items = [];
        $panel = Filament::getCurrentOrDefaultPanel();

        foreach ($this->definitions() as $plugin => $entries) {
            if (! Cachet::canAccessDashboardFeature($plugin)) {
                continue;
            }

            foreach ($entries as $entry) {
                $page = $entry instanceof Page ? $entry : $entry->page;
                if (Gate::denies($page->ability)) {
                    continue;
                }

                $items[] = NavigationItem::make(__($page->label))
                    ->key("plugins.{$plugin}.{$page->id}")
                    ->group(__("cachet::navigation.{$page->group}.label"))
                    ->url($panel->route('plugins.show', [$plugin, $page->id]))
                    ->activeWhen(fn (): bool => original_request()->route('plugin') === $plugin
                        && original_request()->route('page') === $page->id);
            }
        }

        return $items;
    }

    public function resolve(string $plugin, string $id): Page|Dashboard|PluginResource
    {
        $entry = $this->definitions()[$plugin][$id] ?? abort(404);
        abort_unless(Cachet::canAccessDashboardFeature($plugin), 403);
        Gate::authorize(($entry instanceof Page ? $entry : $entry->page)->ability);

        return $entry;
    }

    /** @return array<string, array<string, Page|Dashboard|PluginResource>> */
    private function definitions(): array
    {
        return Definitions::dashboard(array_values($this->plugins->active(Capability::Dashboard)));
    }

    /** @return list<Widget> */
    private function homeWidgets(): array
    {
        $user = Filament::auth()->user();
        if (! $user instanceof FilamentUser || ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            return [];
        }

        $widgets = [];
        $plugins = $this->plugins->active(Capability::Dashboard);
        foreach (Definitions::homeWidgets(array_values($plugins)) as $plugin => $definitions) {
            if (Cachet::canAccessDashboardFeature($plugin)) {
                array_push($widgets, ...array_values($definitions));
            }
        }

        return $widgets;
    }
}
