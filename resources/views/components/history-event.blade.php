@use('Cachet\Enums\ComponentStatusEnum')
@use('Cachet\Models\Incident')
@props(['event', 'detailQuery'])

@php
    $incident = $event instanceof Incident;
    $route = $incident ? 'cachet.status-page.incident' : 'cachet.status-page.schedule';
    $params = [$incident ? 'incident' : 'schedule' => $event, ...$detailQuery];
    $impact = $incident ? $event->components->pluck('pivot.component_status')
        ->filter(fn ($status) => in_array($status, ComponentStatusEnum::outage(), true))
        ->sortByDesc(fn ($status) => $status->severity())->first() : null;
    $accent = $incident ? $impact : ComponentStatusEnum::under_maintenance;
    // Maintenance updates have no completion marker; an old progress message can contradict Complete.
    $latest = $incident ? $event->updates->first() : null;
    $message = $latest?->formattedMessage() ?? ($incident ? $event->formattedMessage() : '');
    $summary = html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
@endphp

<li data-component="status-event" class="status-card">
    <a href="{{ route($route, $params) }}" class="relative flex flex-col gap-1 rounded-lg px-3 py-2 hover:bg-zinc-100 focus-visible:bg-zinc-100 focus-visible:outline-offset-[-2px] dark:hover:bg-white/10 dark:focus-visible:bg-white/10">
        @if ($accent)
            <span aria-hidden="true" class="absolute inset-y-2 start-0 w-0.5 rounded-full bg-current {{ $accent->getTextColorClasses() }}"></span>
        @endif
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
            <span class="min-w-0 text-sm font-semibold wrap-anywhere text-zinc-900 dark:text-zinc-100">{{ $event->name }}</span>
            <span class="shrink-0 text-xs text-zinc-600 dark:text-zinc-400"><x-cachet::timestamp :timestamp="$incident ? $event->timestamp : $event->completed_at" :time-only="true" /></span>
        </div>
        @if (filled($summary))
            <p class="line-clamp-2 text-sm leading-normal wrap-anywhere text-zinc-600 dark:text-zinc-400">@if ($latest)<span class="font-medium">{{ __('cachet::history.latest_update') }}</span> @endif{{ str($summary)->squish()->limit(200) }}</p>
        @endif
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">
            <x-cachet::badge :status="$event->status" />
            @if ($impact)<span>{{ __('cachet::history.reported_impact', ['impact' => $impact->getLabel()]) }}</span>@endif
            @unless ($incident)<span>{{ __('cachet::history.maintenance') }}</span>@endunless
            @if ($event->components->isNotEmpty())<span class="min-w-0 wrap-anywhere">{{ __('cachet::history.affected', ['components' => $event->components->pluck('name')->join(', ', ' '.__('cachet::cachet.and').' ')]) }}</span>@endif
        </div>
    </a>
</li>
