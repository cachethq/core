@use('Cachet\Models\Incident')
@props(['event', 'combined' => false])

@php
    $incident = $event instanceof Incident;
    $route = $incident ? 'cachet.status-page.incident' : 'cachet.status-page.schedule';
    $params = [$incident ? 'incident' : 'schedule' => $event];
    $activeMaintenance = ! $incident;
    $message = $event->updates->first()?->formattedMessage() ?? $event->formattedMessage();
    $summary = html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
@endphp

@if ($activeMaintenance)
    {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_BEFORE) }}
@endif
<li data-component="status-event" class="group/event">
    @if ($combined)
        @include('cachet::components.ongoing-event')
    @else
        <a href="{{ route($route, $params) }}" class="flex flex-col gap-2 px-4 py-3 group-first/event:rounded-t-lg group-last/event:rounded-b-lg hover:bg-zinc-100 focus-visible:bg-zinc-100 focus-visible:outline-offset-[-2px] dark:hover:bg-white/10 dark:focus-visible:bg-white/10">
            <div class="flex flex-col gap-1">
                <div class="flex items-start justify-between gap-4">
                    <span class="min-w-0 text-base font-semibold wrap-anywhere text-zinc-900 dark:text-zinc-100">{{ $event->name }}</span>
                    <span class="flex shrink-0"><x-cachet::badge :status="$event->status" /></span>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">
                    @foreach (['cachet::schedule.started' => $event->scheduled_at, 'cachet::schedule.expected_end' => $event->completed_at] as $label => $timestamp)
                        @if ($timestamp)
                            <span>{{ __($label) }}: <x-cachet::timestamp :$timestamp /></span>
                        @endif
                    @endforeach
                </div>
            </div>
            @if (filled($summary))
                <p class="line-clamp-2 text-sm leading-normal wrap-anywhere text-zinc-600 dark:text-zinc-400">{{ str($summary)->squish()->limit(200) }}</p>
            @endif
            @if ($event->components->isNotEmpty())
                <div class="flex flex-wrap gap-x-2 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">
                    <span class="font-medium">{{ __('cachet::incident.affected_components_header') }}:</span>
                    <ul role="list" class="flex min-w-0 flex-wrap gap-x-2 gap-y-1">
                        @foreach ($event->components as $component)
                            <li class="wrap-anywhere text-zinc-800 dark:text-zinc-200">{{ $component->name }}@unless ($loop->last)<span aria-hidden="true" class="ml-2 text-zinc-400">·</span>@endunless</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </a>
    @endif
</li>
@if ($activeMaintenance)
    {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_AFTER) }}
@endif
