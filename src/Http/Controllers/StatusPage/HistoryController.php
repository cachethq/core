<?php

namespace Cachet\Http\Controllers\StatusPage;

use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Settings\AppSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class HistoryController
{
    public function __invoke(Request $request, AppSettings $settings): Response
    {
        $authenticated = auth()->check();
        $components = Component::query()->viewableBy($authenticated)
            ->with('group')->orderBy('order')->orderBy('id')->get();

        $requested = (array) $request->query('components', []);
        $selected = $components->filter(fn (Component $component) => in_array((string) $component->id, $requested, true))->modelKeys();

        $incidents = Incident::query()->viewableBy($authenticated);
        $schedules = Schedule::query()->published()->inThePast();

        if ($requested !== []) {
            // Only visible component IDs can be used to infer event associations.
            $incidents->whereHas('components', fn ($query) => $query->whereKey($selected));
            $schedules->whereHas('components', fn ($query) => $query->whereKey($selected));
        }

        // Page both event types together before loading the models and their latest updates.
        $events = DB::query()->fromSub(
            (clone $incidents)->selectRaw("id, 'incident' as event_type, COALESCE(occurred_at, created_at) as event_at")->toBase()
                ->unionAll((clone $schedules)->selectRaw("id, 'schedule' as event_type, completed_at as event_at")->toBase()),
            'events',
        )->orderByDesc('event_at')->orderBy('event_type')->orderByDesc('id')->simplePaginate(20)
            ->appends(['components' => $selected === [] ? $requested : $selected]);

        $page = collect($events->items());
        $ids = $page->groupBy('event_type');
        $visibleComponents = fn ($query) => $query->whereKey($components->modelKeys())->orderBy('order')->orderBy('components.id');
        $models = [
            'incident' => $incidents->whereKey($ids->get('incident', collect())->pluck('id')->all())
                ->with(['components' => $visibleComponents, 'updates' => fn ($query) => $query->latest()->orderByDesc('id')->limit(1)])->get()->keyBy('id'),
            'schedule' => $schedules->whereKey($ids->get('schedule', collect())->pluck('id')->all())
                ->with(['components' => $visibleComponents])->get()->keyBy('id'),
        ];

        // Browser-local timestamps cannot share a server-generated day heading.
        $timezone = $settings->timezone;
        $days = $page->map(fn ($event) => $models[$event->event_type]->get($event->id))->filter()
            ->groupBy(fn (Incident|Schedule $event) => $timezone === '-' ? '' : ($event instanceof Incident ? $event->timestamp : $event->completed_at)?->avoidMutation()->timezone($timezone)->toDateString());

        $view = view('cachet::status-page.history', [
            'events' => $events,
            'days' => $days,
            'groups' => $components->groupBy('component_group_id'),
            'selectedNames' => $components->whereIn('id', $selected)->pluck('name')->values(),
            'selected' => $selected,
            'filtered' => $requested !== [],
            'detailQuery' => ['from' => 'history', 'components' => $selected, 'page' => $events->currentPage() > 1 ? $events->currentPage() : null],
        ]);

        return response($request->headers->has('X-Cachet-History') ? $view->fragment('results') : $view)
            ->header('Vary', 'X-Cachet-History');
    }
}
