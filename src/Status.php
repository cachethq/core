<?php

namespace Cachet;

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\SystemStatusEnum;
use Cachet\Models\Component;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Models\Update;
use Cachet\Settings\AppSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class Status
{
    protected ?object $components = null;

    protected ?object $incidents = null;

    public function __construct(private readonly ?bool $viewerAuthenticated = null) {}

    /**
     * Get the current system status as an enum.
     *
     * Outages and unresolved incidents take priority over maintenance.
     * Performance issues and major outages below the threshold count as partial outages.
     */
    public function current(): SystemStatusEnum
    {
        $components = $this->components();

        if ($this->majorOutage()) {
            return SystemStatusEnum::major_outage;
        }

        if ($components->performance_issues || $components->partial_outage || $components->major_outage || $this->incidents()->unresolved) {
            return SystemStatusEnum::partial_outage;
        }

        if ($this->underMaintenance()) {
            return SystemStatusEnum::under_maintenance;
        }

        return $components->total === $components->operational ? SystemStatusEnum::operational : SystemStatusEnum::partial_outage;
    }

    /**
     * Determine if the system is under maintenance.
     */
    public function underMaintenance(): bool
    {
        // Published maintenance can be site-wide, without any linked components.
        return $this->components()->under_maintenance > 0
            || Schedule::query()->published()->inProgress()->exists();
    }

    /**
     * Determine if there is a major outage.
     */
    public function majorOutage(): bool
    {
        if ((int) $this->components()->total === 0) {
            return false;
        }

        $majorOutageRate = app(AppSettings::class)->major_outage_threshold;

        return ((int) $this->components()->major_outage / (int) $this->components()->total) * 100 >= $majorOutageRate;
    }

    /**
     * Get an overview of the components, counted by their effective status.
     *
     * Effective status is resolved per component so that incident impacts and
     * maintenance windows reach the system status, rather than the banner
     * disagreeing with the component list it sits above.
     *
     * @return object{total: int, operational: int, performance_issues: int, partial_outage: int, major_outage: int, under_maintenance: int}
     */
    public function components(): object
    {
        return $this->components ??= $this->tally();
    }

    /**
     * Get an overview of the incidents visible to this audience.
     *
     * @return object{total: int, resolved: int, unresolved: int}
     */
    public function incidents(): object
    {
        return $this->incidents ??= Incident::query()
            ->viewableBy($this->viewerAuthenticated ?? false)
            ->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw('coalesce(sum(case when status = ? then 1 else 0 end), 0) as resolved', [IncidentStatusEnum::fixed->value])
            ->selectRaw('coalesce(sum(case when status is null or status <> ? then 1 else 0 end), 0) as unresolved', [IncidentStatusEnum::fixed->value])
            ->first();
    }

    /**
     * Get the latest change to a visible component, incident or maintenance notice.
     *
     * Linking a component to an incident does not touch the component itself, so
     * incidents and their updates are considered too. Otherwise the status page
     * keeps showing the last time a component was edited, even after incidents
     * have been opened and resolved since.
     */
    public function lastUpdated(): ?CarbonInterface
    {
        return collect([
            $this->componentQuery()
                ->latest('updated_at')
                ->value('updated_at'),
            Incident::query()
                ->viewableBy($this->viewerAuthenticated ?? false)
                ->latest('updated_at')
                ->value('updated_at'),
            Schedule::query()->published()->latest('updated_at')->value('updated_at'),
            Update::query()
                ->where('updateable_type', (new Schedule)->getMorphClass())
                ->whereIn('updateable_id', Schedule::query()->published()->select('id'))
                ->latest('updated_at')
                ->value('updated_at'),
            Update::query()
                ->where('updateable_type', (new Incident)->getMorphClass())
                ->whereIn('updateable_id', Incident::query()->viewableBy($this->viewerAuthenticated ?? false)->select('id'))
                ->latest('updated_at')
                ->value('updated_at'),
        ])->filter()->max();
    }

    /**
     * Tally the enabled components by their effective status.
     *
     * The database counts the baseline, which is all that most components have.
     * Only those actually carrying an impact — an unresolved incident or a
     * maintenance window in progress — are loaded, and each is moved out of its
     * baseline bucket and into its effective one.
     *
     * @return object{total: int, operational: int, performance_issues: int, partial_outage: int, major_outage: int, under_maintenance: int}
     */
    private function tally(): object
    {
        $counts = $this->componentQuery()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tally = collect(ComponentStatusEnum::cases())
            ->mapWithKeys(fn (ComponentStatusEnum $status) => [
                $status->name => (int) $counts->get($status->value, 0),
            ]);

        $total = $tally->sum();
        $incidents = $this->viewerAuthenticated === null ? 'unresolvedIncidents' : 'statusPageIncidents';

        $this->componentQuery()
            ->where(fn (Builder $query) => $query
                ->whereHas($incidents)
                ->orWhereHas('activeMaintenance'))
            ->with([$incidents, 'activeMaintenance'])
            ->each(function (Component $component) use (&$tally): void {
                $baseline = $component->status;
                $effective = $component->latest_status;

                if ($baseline === $effective) {
                    return;
                }

                $tally[$baseline->name] = $tally[$baseline->name] - 1;
                $tally[$effective->name] = $tally[$effective->name] + 1;
            });

        return (object) [...$tally->all(), 'total' => $total];
    }

    /** @return Builder<Component> */
    private function componentQuery(): Builder
    {
        return $this->viewerAuthenticated === null
            ? Component::query()->enabled()
            : Component::query()->viewableBy($this->viewerAuthenticated);
    }
}
