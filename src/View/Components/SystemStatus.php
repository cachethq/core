<?php

namespace Cachet\View\Components;

use Cachet\Cachet;
use Cachet\Enums\ComponentGroupVisibilityEnum;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceOrderColumnEnum;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\ComponentStatusChange;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\Component as ViewComponent;
use Illuminate\View\View;

/**
 * @phpstan-type StatusDays Collection<string, covariant ComponentStatusEnum|null>
 * @phpstan-type ComponentDays Collection<string, ComponentStatusEnum>
 * @phpstan-type DayEvent array{label: string, status: ComponentStatusEnum, icon: string}
 * @phpstan-type DayEvents Collection<string, list<DayEvent>>
 * @phpstan-type Outage array{start: CarbonInterface, end: ?CarbonInterface, incident: Incident}
 * @phpstan-type Outages Collection<int, covariant Outage>
 * @phpstan-type Uptime array{uptime: float|null, available_seconds: float, operational_seconds: float}
 * @phpstan-type ComponentRow array{model: Component, status: ComponentStatusEnum, days: ComponentDays, events: DayEvents, full: Uptime, compact: Uptime}
 * @phpstan-type GroupRow array{model: ComponentGroup, expanded: bool, components: Collection<int, covariant ComponentRow>, status: ComponentStatusEnum, days: StatusDays, events: DayEvents, full: Uptime, compact: Uptime}
 */
class SystemStatus extends ViewComponent
{
    private const DAYS = 90;

    private const COMPACT_DAYS = 30;

    private Carbon $start;

    private Carbon $compactStart;

    private Carbon $end;

    public function __construct()
    {
        $this->end = now();
        $this->start = $this->end->clone()->subDays(self::DAYS - 1)->startOfDay();
        $this->compactStart = $this->end->clone()->subDays(self::COMPACT_DAYS - 1)->startOfDay();
    }

    public function render(): View|Closure|string
    {
        $groups = $this->groups();
        $ungroupedComponents = $this->components(
            Component::query()->enabled()->whereNull('component_group_id')->orderBy('order')
        );

        return view('cachet::components.system-status', [
            'from' => $this->start,
            'compactFrom' => $this->compactStart,
            'compactDays' => self::COMPACT_DAYS,
            'to' => $this->end,
            'groups' => $groups,
            'ungroupedComponents' => $ungroupedComponents,
        ]);
    }

    /**
     * Fetch visible groups and calculate their component and aggregate uptime.
     *
     * @return Collection<int, covariant GroupRow>
     */
    private function groups(): Collection
    {
        $componentsWithActiveIncidents = $this->componentsWithActiveIncidents();

        $groups = ComponentGroup::query()
            ->visible(auth()->check())
            ->orderBy('order')
            ->when(auth()->check(), fn (Builder $query) => $query->users(), fn ($query) => $query->guests())
            ->get()
            ->toBase()
            ->map(function (ComponentGroup $group) use ($componentsWithActiveIncidents): array {
                $components = $this->components(
                    $group->components()->enabled()->orderBy('order')
                )->sortBy(
                    fn (array $row) => $group->order_column === ResourceOrderColumnEnum::Status
                        ? $row['status']->severity()
                        : $row['model']->orderableBy($group),
                    descending: $group->effectiveOrderDirection()?->descending() ?? false,
                )->values();

                /** @var GroupRow $row */
                $row = [
                    'model' => $group,
                    'expanded' => $this->isExpanded($group, $components, $componentsWithActiveIncidents),
                    'components' => $components,
                    'status' => $this->worstStatus($components->pluck('status')) ?? ComponentStatusEnum::unknown,
                    'days' => $this->aggregateDays($components),
                    'events' => $this->aggregateEvents($components),
                    'full' => $this->aggregateUptime($components->pluck('full')),
                    'compact' => $this->aggregateUptime($components->pluck('compact')),
                ];

                return $row;
            })
            ->filter(fn (array $group): bool => $group['components']->isNotEmpty())
            ->values();

        /** @var Collection<int, covariant GroupRow> $groups */
        return $groups;
    }

    /**
     * Fetch the IDs of components affected by an unresolved incident the current viewer can see.
     *
     * @return Collection<int, int>
     */
    private function componentsWithActiveIncidents(): Collection
    {
        $authenticated = Cachet::user() !== null;

        return Component::query()
            ->whereHas('incidents', fn ($query) => $query->whereIn('incidents.id', Incident::query()->unresolved()->viewableBy($authenticated)->select('id')))
            ->pluck('id')
            ->toBase();
    }

    /**
     * Determine whether a group renders open, judged only by the components it displays.
     *
     * @param  Collection<int, covariant ComponentRow>  $components
     * @param  Collection<int, int>  $componentsWithActiveIncidents
     */
    private function isExpanded(ComponentGroup $group, Collection $components, Collection $componentsWithActiveIncidents): bool
    {
        return match ($group->collapsed) {
            ComponentGroupVisibilityEnum::expanded => true,
            ComponentGroupVisibilityEnum::collapsed_unless_incident => $components
                ->contains(fn (array $component): bool => $componentsWithActiveIncidents->contains($component['model']->getKey())),
            default => false,
        };
    }

    /**
     * Load the history needed to calculate each component's uptime.
     *
     * @param  Builder<Component>|HasMany<Component, ComponentGroup>  $query
     * @return Collection<int, covariant ComponentRow>
     */
    private function components(Builder|HasMany $query): Collection
    {
        $components = $query
            ->with([
                'statusChanges' => fn ($query) => $query->where('created_at', '>=', $this->start)->orderBy('created_at'),
                'incidents' => fn ($query) => $query
                    ->viewableBy(auth()->check())
                    ->where(function ($query): void {
                        $query->where('incidents.occurred_at', '>=', $this->start)
                            ->orWhere('incidents.created_at', '>=', $this->start)
                            ->orWhereIn('incidents.status', IncidentStatusEnum::unresolved())
                            ->orWhereNull('incidents.status')
                            ->orWhere('incidents.status_changed_at', '>=', $this->start)
                            ->orWhereHas('updates', fn ($query) => $query->whereNotNull('status')->where('updates.created_at', '>=', $this->start));
                    })
                    ->with(['updates' => fn ($query) => $query->whereNotNull('status')->orderBy('created_at')->orderBy('id')]),
                'schedules' => fn ($query) => $query
                    ->published()
                    ->where('scheduled_at', '<=', $this->end)
                    ->where(fn ($query) => $query->whereNull('completed_at')->orWhere('completed_at', '>=', $this->start)),
            ])
            ->get()
            ->toBase()
            ->map(function (Component $component): array {
                $outages = $component->incidents->flatMap($this->incidentIntervals(...));
                $uptime = $this->uptime($component, $outages);

                /** @var ComponentRow $row */
                $row = [
                    'model' => $component,
                    'status' => $this->statusAt($component, $this->end, $outages) ?? ComponentStatusEnum::unknown,
                    'events' => $this->events($component, $uptime['days'], $outages),
                    ...$uptime,
                ];

                return $row;
            });

        /** @var Collection<int, covariant ComponentRow> $components */
        return $components;
    }

    /**
     * Calculate daily severity and exact uptime from every effective status interval.
     *
     * @param  Outages  $outages
     * @return array{days: ComponentDays, full: Uptime, compact: Uptime}
     */
    private function uptime(Component $component, Collection $outages): array
    {
        $days = collect($this->start->toPeriod($this->end))
            ->keyBy(fn (Carbon $day): string => $day->toDateString())
            ->map(fn (): ComponentStatusEnum => $this->noDataStatus());
        $boundaries = collect([$this->start, $this->end, $component->created_at])
            ->merge($component->statusChanges->pluck('created_at'))
            ->merge($outages->flatMap(fn (array $interval): array => [$interval['start'], $interval['end']]))
            ->merge($component->schedules->flatMap(fn (Schedule $schedule): array => [
                $schedule->scheduled_at,
                $schedule->completed_at ?? $this->end,
            ]))
            ->merge($this->start->toPeriod($this->end)->map(fn (Carbon $day): Carbon => $day->clone()->startOfDay()))
            ->filter(fn (?CarbonInterface $boundary): bool => $boundary !== null && $boundary->betweenIncluded($this->start, $this->end))
            ->push($this->end)
            ->unique(fn (CarbonInterface $boundary): string => $boundary->toISOString())
            ->sort()
            ->values();
        $intervals = collect();

        $boundaries->sliding(2)->each(function (Collection $interval) use ($component, $days, $outages, $intervals): void {
            [$from, $to] = $interval->values();
            $status = $this->statusAt($component, $from, $outages);

            if ($status === null || $status === ComponentStatusEnum::unknown) {
                return;
            }

            $seconds = $from->diffInSeconds($to);
            // Midnight is already an interval boundary, including the first compact day.
            $intervals->push([
                'from' => $from,
                'available_seconds' => $seconds,
                'operational_seconds' => $status === ComponentStatusEnum::operational ? $seconds : 0.0,
            ]);
            $date = $from->toDateString();
            $days->put($date, $this->worstStatus(collect([$days->get($date), $status])));
        });

        return [
            'days' => $days,
            'full' => $this->aggregateUptime($intervals),
            'compact' => $this->aggregateUptime($intervals->where('from', '>=', $this->compactStart)),
        ];
    }

    private function noDataStatus(): ComponentStatusEnum
    {
        return ComponentStatusEnum::unknown;
    }

    /**
     * Collect the visible events that explain each day's indicator.
     *
     * @param  ComponentDays  $days
     * @param  Outages  $outages
     * @return DayEvents
     */
    private function events(Component $component, Collection $days, Collection $outages): Collection
    {
        return $days->map(function (ComponentStatusEnum $status, string $date) use ($component, $outages): array {
            $start = Carbon::parse($date)->startOfDay();
            $end = $start->clone()->addDay();

            $incidents = $outages
                ->filter(fn (array $interval): bool => $interval['start']->lt($end) && ($interval['end']?->gt($start) ?? true))
                ->pluck('incident')
                ->map(fn (Incident $incident): array => [
                    'label' => $incident->name,
                    'status' => $this->impactStatus($incident->pivot->component_status),
                    'icon' => 'cachet-incident',
                ])
                ->toBase();
            $schedules = $component->schedules
                ->filter(fn (Schedule $schedule): bool => $schedule->scheduled_at?->lt($end) === true && ($schedule->completed_at === null || $schedule->completed_at->gt($start)))
                ->map(fn (Schedule $schedule): array => [
                    'label' => $schedule->name,
                    'status' => $this->impactStatus($schedule->pivot->component_status),
                    'icon' => 'cachet-maintenance',
                ])
                ->toBase();
            $changes = $component->statusChanges
                ->filter(fn (ComponentStatusChange $change): bool => $change->created_at?->gte($start) === true && $change->created_at->lt($end))
                ->map(fn (ComponentStatusChange $change): array => [
                    'label' => trans_choice('cachet::system_status.status_changed', 1, ['status' => $change->new_status->getLabel()]),
                    'status' => $change->new_status,
                    'icon' => $change->new_status->getIcon(),
                ]);

            return array_values($incidents
                ->merge($schedules)
                ->merge($changes)
                ->unique(fn (array $event): string => $event['label'].'-'.$event['status']->value.'-'.$event['icon'])
                ->values()
                ->all());
        });
    }

    private function impactStatus(mixed $status): ComponentStatusEnum
    {
        if ($status instanceof ComponentStatusEnum) {
            return $status;
        }

        return ComponentStatusEnum::tryFrom((int) $status) ?? ComponentStatusEnum::unknown;
    }

    /** @param Outages $outages */
    private function statusAt(Component $component, CarbonInterface $time, Collection $outages): ?ComponentStatusEnum
    {
        if ($component->created_at === null || $time->lt($component->created_at)) {
            return null;
        }

        $effectiveChanges = $component->statusChanges
            ->filter(fn ($change): bool => $change->created_at->lte($time));

        if ($effectiveChanges->isNotEmpty()) {
            $baseline = $effectiveChanges->last()->new_status;
        } elseif ($component->statusChanges->isNotEmpty()) {
            $baseline = $component->statusChanges->first()->old_status ?? $component->status;
        } else {
            $baseline = $component->status;
        }
        $incidentStatuses = $outages
            ->filter(fn (array $interval): bool => $interval['start']->lte($time) && ($interval['end']?->gt($time) ?? true))
            ->pluck('incident.pivot.component_status');
        $scheduleStatuses = $component->schedules
            ->filter(fn (Schedule $schedule): bool => $schedule->scheduled_at?->lte($time) === true && ($schedule->completed_at === null || $schedule->completed_at->gt($time)))
            ->pluck('pivot.component_status');

        // Maintenance replaces the baseline, but a concurrent incident still takes precedence.
        if ($scheduleStatuses->isNotEmpty()) {
            $baseline = $this->worstStatus($scheduleStatuses) ?? ComponentStatusEnum::under_maintenance;
        }

        return $this->worstStatus($incidentStatuses->push($baseline));
    }

    /**
     * A fix closes one interval. Reopening starts another without counting the recovered gap.
     *
     * @return list<Outage>
     */
    private function incidentIntervals(Incident $incident): array
    {
        $intervals = [];
        $start = $incident->timestamp;

        foreach ($incident->updates as $update) {
            if ($update->status !== IncidentStatusEnum::fixed) {
                $start ??= $update->created_at;

                continue;
            }

            if ($start !== null && $update->created_at !== null) {
                $intervals[] = ['start' => $start, 'end' => $update->created_at, 'incident' => $incident];
                $start = null;
            }
        }

        // Only a transition can close or reopen an interval, never a later edit to the report.
        $fixed = $incident->status === IncidentStatusEnum::fixed;
        $transition = $incident->status_changed_at ?? $incident->created_at;
        if (! $fixed) {
            $start ??= $transition;
        }
        if ($start !== null) {
            $intervals[] = ['start' => $start, 'end' => $fixed ? $transition : null, 'incident' => $incident];
        }

        return $intervals;
    }

    /**
     * @param  iterable<array-key, ComponentStatusEnum|null>  $statuses
     */
    private function worstStatus(iterable $statuses): ?ComponentStatusEnum
    {
        return collect($statuses)
            ->filter(fn (?ComponentStatusEnum $status): bool => $status !== null && $status !== ComponentStatusEnum::unknown)
            ->sortByDesc(fn (ComponentStatusEnum $status): int => $status->severity())
            ->first();
    }

    /**
     * @param  Collection<int, covariant ComponentRow>  $components
     * @return StatusDays
     */
    private function aggregateDays(Collection $components): Collection
    {
        /** @var StatusDays $days */
        $days = collect($this->start->toPeriod($this->end))->mapWithKeys(function (Carbon $day) use ($components): array {
            $date = $day->toDateString();

            return [$date => $this->worstStatus($components->pluck('days')->map(fn (Collection $days) => $days->get($date)))];
        });

        return $days;
    }

    /**
     * @param  Collection<int, covariant ComponentRow>  $components
     * @return DayEvents
     */
    private function aggregateEvents(Collection $components): Collection
    {
        return collect($this->start->toPeriod($this->end))->mapWithKeys(function (Carbon $day) use ($components): array {
            $date = $day->toDateString();
            $events = array_values($components
                ->pluck('events')
                ->flatMap(fn (Collection $events): array => $this->eventsForDate($events, $date))
                ->unique(fn (array $event): string => $event['label'].'-'.$event['status']->value.'-'.$event['icon'])
                ->values()
                ->all());

            return [$date => $events];
        });
    }

    /**
     * @param  DayEvents  $events
     * @return list<DayEvent>
     */
    private function eventsForDate(Collection $events, string $date): array
    {
        return $events->get($date, []);
    }

    /**
     * @param  Collection<int, covariant array{available_seconds: float, operational_seconds: float, ...}>  $durations
     * @return Uptime
     */
    private function aggregateUptime(Collection $durations): array
    {
        $availableSeconds = $durations->sum('available_seconds');
        $operationalSeconds = $durations->sum('operational_seconds');

        return [
            'uptime' => $availableSeconds > 0 ? ($operationalSeconds / $availableSeconds) * 100 : null,
            'available_seconds' => $availableSeconds,
            'operational_seconds' => $operationalSeconds,
        ];
    }
}
