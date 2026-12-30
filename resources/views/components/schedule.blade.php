@use('Cachet\Enums\ScheduleStatusEnum')
@props([
    'schedule',
    'headingLevel' => 3,
])

@php($isDetail = $headingLevel === 1)
@php($timezone = $appSettings->timezone === '-' ? null : $appSettings->timezone)
@php($start = $schedule->scheduled_at?->avoidMutation()->timezone($timezone ?? 'UTC'))

{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_BEFORE) }}
<li data-component="schedule" data-schedule-id="{{ $schedule->getKey() }}" class="px-4 py-3" @unless($isDetail) x-data x-disclosure @endunless>
    <div data-slot="content" class="relative flex flex-col gap-2">
        @if (! $isDetail && $start)
            <div class="absolute start-0 top-0 flex min-h-12 w-12 flex-col items-center justify-center rounded-lg border border-zinc-900/10 text-xs font-medium uppercase dark:border-white/15">
                <span @if (! $timezone) x-text="new Date(@js($start)).toLocaleDateString(undefined, { month: 'short' })" @endif>{{ $start->translatedFormat('M') }}</span>
                <span class="text-lg leading-tight font-semibold text-zinc-900 dark:text-zinc-100" @if (! $timezone) x-text="new Date(@js($start)).getDate()" @endif>{{ $start->day }}</span>
            </div>
        @endif
        <div data-slot="header" @class(['relative flex flex-col gap-1', 'min-h-12 justify-center pe-12' => ! $isDetail, 'ps-16' => ! $isDetail && $start])>
            <div class="flex flex-col-reverse items-start justify-between gap-2 sm:flex-row sm:gap-4">
                @if ($isDetail)
                    <h1 data-slot="title" class="min-w-0 text-xl font-semibold wrap-anywhere tracking-tight text-zinc-900 dark:text-zinc-100">
                        {{ $schedule->name }}
                    </h1>
                @else
                    <h3 data-slot="title" class="min-w-0 font-semibold wrap-anywhere text-zinc-900 dark:text-zinc-100">
                        <a href="{{ route('cachet.status-page.schedule', ['schedule' => $schedule]) }}" class="transition hover:text-accent-content">
                            {{ $schedule->name }}
                        </a>
                    </h3>
                @endif
                @if ($isDetail)
                    <div data-slot="status" class="flex shrink-0">
                        <x-cachet::badge :status="$schedule->status" />
                    </div>
                @endif
            </div>
            <div data-slot="timestamp" @class([
                'flex flex-wrap text-xs text-zinc-600 dark:text-zinc-400',
                'gap-x-8 gap-y-2 pt-1' => $isDetail,
                'gap-x-4 gap-y-1' => ! $isDetail,
            ])>
                @foreach ([
                    ($schedule->status === ScheduleStatusEnum::upcoming ? 'cachet::schedule.starts' : 'cachet::schedule.started') => $schedule->scheduled_at,
                    ($schedule->status === ScheduleStatusEnum::complete ? 'cachet::schedule.completed' : 'cachet::schedule.expected_end') => $schedule->completed_at,
                ] as $label => $timestamp)
                    @if ($timestamp)
                        <span @class(['flex flex-col items-start gap-0.5' => $isDetail])>
                            <span @class(['font-semibold text-zinc-900 dark:text-zinc-100' => $isDetail])>{{ __($label) }}{{ $isDetail ? '' : ':' }}</span>
                            <x-cachet::timestamp :$timestamp :time-only="! $isDetail && $timezone && $start?->isSameDay($timestamp->avoidMutation()->timezone($timezone))" />
                        </span>
                    @endif
                @endforeach
            </div>
            @if (! $isDetail && $schedule->components->isNotEmpty())
                <span data-slot="affected-components" class="text-xs wrap-anywhere text-zinc-600 dark:text-zinc-400">
                    {{ __('cachet::system_status.affects', ['components' => $schedule->components->pluck('name')->join(', ', ' '.__('cachet::cachet.and').' ')]) }}
                </span>
            @endif
            @unless ($isDetail)
                <button type="button" x-disclosure:button aria-label="{{ $schedule->name }}" class="absolute end-0 top-1/2 flex size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg hover:bg-zinc-100 dark:hover:bg-white/10">
                    <x-heroicon-m-chevron-right class="size-5" ::class="$disclosure.isOpen ? 'rotate-90' : 'rtl:rotate-180'" aria-hidden="true" />
                </button>
            @endunless
        </div>

        <div @unless($isDetail) x-disclosure:panel x-cloak class="space-y-3 pt-2 sm:ps-16" @endunless>
            <div data-slot="message" class="prose prose-sm prose-zinc max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $schedule->formattedMessage() !!}</div>

            @if (! $isDetail && $schedule->updates->isNotEmpty())
                <div data-slot="updates" class="border-t border-zinc-900/5 pt-3 dark:border-white/10">
                    <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('cachet::schedule.updates') }}</h4>
                    <x-cachet::schedule-updates :$schedule />
                </div>
            @endif
        </div>
    </div>
</li>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_AFTER) }}
