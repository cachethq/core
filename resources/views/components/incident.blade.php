@use('Cachet\Enums\IncidentStatusEnum')
@props([
    'date',
    'incidents',
    'schedules' => [],
    'withDate' => true,
    'headingLevel' => 3,
    'showAffectedComponents' => true,
])

{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_INCIDENTS_BEFORE) }}
<div data-component="incident-day" data-date="{{ $date }}" class="relative flex flex-col gap-2" x-data>
    @if($withDate)
        <h3 data-slot="date" class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">
            <time datetime="{{ $date }}" x-text="new Date(@js($date.'T00:00:00')).toLocaleDateString(undefined, { dateStyle: 'medium' })"></time>
        </h3>
    @endif

    @foreach($incidents as $incident)
        <article data-component="incident"
             data-incident-id="{{ $incident->getKey() }}"
             x-data="{ timestamp: new Date(@js($incident->timestamp)) }"
             @class(['group relative', 'flex flex-col gap-4' => $headingLevel === 1, 'status-card' => $headingLevel !== 1])>
            <div data-slot="header" @class([
                'flex flex-col gap-2 px-4 py-3',
                'status-card' => $headingLevel === 1,
                'border-b border-zinc-900/5 dark:border-white/10' => $headingLevel !== 1,
            ])>
                <div class="flex flex-col-reverse items-start justify-between gap-2 sm:flex-row sm:gap-4">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex items-center gap-2">
                            @if ($headingLevel === 1)
                                <h1 data-slot="title" class="min-w-0 wrap-anywhere text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                                    {{ $incident->name }}
                                </h1>
                            @else
                                <h3 data-slot="title" class="min-w-0 wrap-anywhere text-base font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                                    <a href="{{ route('cachet.status-page.incident', $incident) }}" class="transition hover:text-accent-content">{{ $incident->name }}</a>
                                </h3>
                            @endif
                            @auth
                                <a href="{{ $incident->filamentDashboardEditUrl() }}"
                                   class="text-zinc-400 transition hover:text-zinc-700 dark:text-zinc-500 dark:hover:text-zinc-200"
                                   title="{{ __('cachet::incident.edit_button_title') }}">
                                    <x-heroicon-m-pencil-square class="size-4" />
                                </a>
                            @endauth
                        </div>
                        <span data-slot="timestamp" class="text-xs text-zinc-500 dark:text-zinc-400">
                            <x-cachet::timestamp :timestamp="$incident->timestamp" />
                        </span>
                    </div>
                    <div data-slot="status" class="flex shrink-0">
                        <x-cachet::badge :status="$incident->latestStatus ?? IncidentStatusEnum::unknown" />
                    </div>
                </div>

                @if ($showAffectedComponents && $incident->components->isNotEmpty())
                    <div data-slot="affected-components" class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('cachet::incident.affected_components_header') }}: {{ $incident->components->pluck('name')->join(', ', ' '.__('cachet::cachet.and').' ') }}
                    </div>
                @endif
            </div>

            <div data-slot="updates" @class(['relative', 'status-card' => $headingLevel === 1])>
                    @if ($headingLevel === 1)
                        <h2 class="px-4 pt-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('cachet::cachet.updates') }}</h2>
                    @endif
                    <div class="flex flex-col divide-y divide-zinc-900/5 px-4 dark:divide-white/10">
                        @foreach ($incident->updates as $update)
                            @php($updateStatus = $update->status ?? IncidentStatusEnum::unknown)
                            <div @if($headingLevel === 1) id="update-{{ $update->getKey() }}" @endif data-component="incident-update" data-update-id="{{ $update->getKey() }}" class="relative py-3" x-data="{ timestamp: new Date(@js($update->created_at)) }">
                                {{-- The segment continues the color of the marker directly above it. --}}
                                <span data-slot="timeline-rail" aria-hidden="true" class="pointer-events-none absolute top-[26px] -left-[38px] hidden h-full border-l-2 border-dotted border-custom-600/60 lg:block dark:border-custom-400/60"
                                      style="{{ Illuminate\Support\Arr::toCssStyles(\Filament\Support\get_color_css_variables($updateStatus->getColor(), shades: [400, 600])) }}"></span>
                                <x-cachet::incident-update-status :status="$updateStatus" />
                                <h3 class="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ $update->status?->getLabel() ?? __('Update') }}</h3>
                                <x-cachet::update-timestamp :timestamp="$update->created_at"
                                    :previous="$headingLevel === 1 ? ($incident->updates->get($loop->index + 1)?->created_at ?? $incident->timestamp) : null" />
                                <div data-slot="message" class="prose prose-sm prose-zinc mt-1 max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $update->formattedMessage() !!}</div>
                            </div>
                        @endforeach
                        <div @if($headingLevel === 1) id="reported" @endif data-component="incident-update" data-update-id="reported" class="relative py-3" x-data="{ timestamp: new Date(@js($incident->timestamp)) }">
                            {{-- Notes alone do not change the reported status. --}}
                            @php($reportStatus = $incident->updates->isEmpty() || (! $incident->status_changed_at && $incident->updates->whereNotNull('status')->isEmpty()) ? $incident->status : null)
                            <span data-slot="timeline-rail" aria-hidden="true" class="pointer-events-none absolute top-[26px] bottom-0 -left-[38px] hidden max-h-24 border-l-2 border-dotted border-custom-600/60 mask-b-from-0% lg:block dark:border-custom-400/60"
                                  style="{{ Illuminate\Support\Arr::toCssStyles(\Filament\Support\get_color_css_variables(($reportStatus ?? IncidentStatusEnum::unknown)->getColor(), shades: [400, 600])) }}"></span>
                            <x-cachet::incident-update-status :status="$reportStatus ?? IncidentStatusEnum::unknown" />
                            <h3 class="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ $reportStatus?->getLabel() ?? __('cachet::incident.status.reported') }}</h3>
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                <x-cachet::timestamp :timestamp="$incident->timestamp" />
                            </span>
                            <div data-slot="message" class="prose prose-sm prose-zinc mt-1 max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $incident->formattedMessage() !!}</div>
                        </div>
                    </div>
                </div>
        </article>
    @endforeach

    @foreach($schedules as $schedule)
        <article data-component="schedule"
             data-schedule-id="{{ $schedule->getKey() }}"
             x-data="{ timestamp: new Date(@js($schedule->completed_at)) }"
             class="status-card group relative">
            <div data-slot="header" @class([
                'flex flex-col gap-2 px-4 py-3',
                'border-b border-zinc-900/5 dark:border-white/10' => $schedule->updates->isNotEmpty(),
            ])>

                <div class="flex flex-col-reverse items-start justify-between gap-2 sm:flex-row sm:gap-4">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <h3 data-slot="title" class="wrap-anywhere text-base font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                            {{ $schedule->name }}
                        </h3>
                        <span data-slot="timestamp" class="text-xs text-zinc-500 dark:text-zinc-400">
                            <x-cachet::timestamp :timestamp="$schedule->completed_at" />
                        </span>
                    </div>
                    <div data-slot="status" class="flex shrink-0">
                        <x-cachet::badge :status="$schedule->status" />
                    </div>
                </div>

                @if ($schedule->components->isNotEmpty())
                    <div data-slot="affected-components" class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('cachet::incident.affected_components_header') }}: {{ $schedule->components->pluck('name')->join(', ', ' '.__('cachet::cachet.and').' ') }}
                    </div>
                @endif

                @if ($schedule->updates->isEmpty() && $schedule->formattedMessage())
                    <div data-slot="message" class="prose prose-sm prose-zinc max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $schedule->formattedMessage() !!}</div>
                @endif
            </div>

            @if ($schedule->updates->isNotEmpty())
                <div data-slot="updates" class="flex flex-col divide-y divide-zinc-900/5 px-4 dark:divide-white/10">
                    @foreach ($schedule->updates as $update)
                        <div data-component="schedule-update" data-update-id="{{ $update->getKey() }}" class="relative py-3" x-data="{ timestamp: new Date(@js($update->created_at)) }">
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">
                                <x-cachet::timestamp :timestamp="$update->created_at" />
                            </span>
                            <div data-slot="message" class="prose prose-sm prose-zinc mt-1 max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $update->formattedMessage() !!}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    @endforeach

    @if (count($incidents) === 0 && count($schedules) === 0)
        <p data-slot="empty" class="px-2 py-1 text-sm text-zinc-500 dark:text-zinc-400">
            {{ __('cachet::incident.no_incidents_reported') }}
        </p>
    @endif
</div>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_INCIDENTS_AFTER) }}
