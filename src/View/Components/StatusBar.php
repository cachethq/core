<?php

namespace Cachet\View\Components;

use Cachet\Models\Incident;
use Cachet\Status;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component as ViewComponent;

class StatusBar extends ViewComponent
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        protected readonly Status $status,
        public readonly bool $isHeading = false,
        private readonly ?Collection $activeIncidents = null,
        private readonly ?Collection $maintenance = null,
        public readonly bool $showHistory = true,
    ) {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $events = null;

        if ($this->activeIncidents !== null) {
            // Preserve newest-first order for equal impacts and keep schedules after incidents.
            $events = $this->activeIncidents->toBase()
                ->sortByDesc(fn (Incident $incident) => $incident->components->max(fn ($component) => $component->pivot->component_status?->severity()) ?? 0)
                ->values()->concat($this->maintenance ?? []);
        }

        return view('cachet::components.status-bar', [
            'status' => $this->status->current(),
            'lastUpdated' => $this->status->lastUpdated(),
            'events' => $events,
        ]);
    }
}
