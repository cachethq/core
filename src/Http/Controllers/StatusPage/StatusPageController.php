<?php

namespace Cachet\Http\Controllers\StatusPage;

use Cachet\Enums\ScheduleStatusEnum;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Settings\AppSettings;
use Illuminate\View\View;

class StatusPageController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected AppSettings $appSettings)
    {
        //
    }

    /**
     * Show the status page.
     */
    public function index(): View
    {
        $authenticated = auth()->check();
        $schedules = Schedule::query()->with([
            'components' => fn ($query) => $query->viewableBy($authenticated)->orderBy('order')->orderBy('components.id'),
            'updates' => fn ($query) => $query->latest()->orderByDesc('id'),
        ])->published()->incomplete()->orderBy('scheduled_at')->get();

        [$maintenanceInProgress, $upcomingSchedules] = $schedules
            ->partition(fn (Schedule $schedule): bool => $schedule->status === ScheduleStatusEnum::in_progress);

        return view('cachet::status-page.index', [
            // Published homepage overrides still read the complete list of open schedules.
            'schedules' => $schedules,
            'upcomingSchedules' => $upcomingSchedules,
            'maintenanceInProgress' => $maintenanceInProgress,

            'display_graphs' => $this->appSettings->display_graphs,
            'activeIncidents' => $this->appSettings->display_system_status && $this->appSettings->active_incidents_only ? Incident::query()
                ->viewableBy($authenticated)
                ->unresolved()
                ->with([
                    'updates' => fn ($query) => $query->latest()->orderByDesc('id')->limit(1),
                    'components' => fn ($query) => $query->viewableBy($authenticated)->orderBy('order')->orderBy('components.id'),
                ])
                ->orderByRaw('COALESCE(occurred_at, created_at) DESC')
                ->orderByDesc('id')
                ->get() : null,
        ]);
    }

    /**
     * Show the details of a particular incident.
     */
    public function show(Incident $incident): View
    {
        abort_unless($incident->isViewableBy(auth()->check(), includeUnpublished: auth()->check()), 404);

        return view('cachet::status-page.incident', [
            'incident' => $incident->load([
                'components' => fn ($query) => $query->viewableBy(auth()->check())
                    ->with($this->appSettings->show_component_tags ? ['tags'] : []),
                'updates' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            ]),
        ]);
    }

    /**
     * Show the details of a particular schedule.
     */
    public function schedule(Schedule $schedule): View
    {
        abort_if(! $schedule->isPublished() && ! auth()->check(), 404);

        return view('cachet::status-page.schedule', [
            'schedule' => $schedule->load([
                'components' => fn ($query) => $query->viewableBy(auth()->check())
                    ->with($this->appSettings->show_component_tags ? ['tags'] : []),
                'updates' => fn ($query) => $query->latest()->orderByDesc('id'),
            ]),
        ]);
    }
}
