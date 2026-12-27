@use('Cachet\Enums\ScheduleStatusEnum')
@props([
    'schedule',
    'headingLevel' => 3,
])

@php($isDetail = $headingLevel === 1)

{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_BEFORE) }}
<li data-component="schedule" data-schedule-id="{{ $schedule->getKey() }}" class="px-4 py-3">
    <div data-slot="content" class="flex flex-col gap-2">
        <div data-slot="header" class="flex flex-col gap-1">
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
                <div data-slot="status" class="flex shrink-0">
                    <x-cachet::badge :status="$schedule->status" />
                </div>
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
                            <x-cachet::timestamp :$timestamp />
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        <div data-slot="message" class="prose prose-sm prose-zinc max-w-none wrap-anywhere dark:prose-invert prose-a:text-accent-content prose-a:underline prose-p:leading-normal">{!! $schedule->formattedMessage() !!}</div>

        @if (! $isDetail && $schedule->components->isNotEmpty())
            <div data-slot="affected-components" class="text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Affected Components') }}: {{ $schedule->components->pluck('name')->join(', ', ' and ') }}
            </div>
        @endif

        @if (! $isDetail && $schedule->updates->isNotEmpty())
            <div data-slot="updates" class="border-t border-zinc-900/5 pt-3 dark:border-white/10">
                <h4 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('cachet::schedule.updates') }}</h4>
                <x-cachet::schedule-updates :$schedule />
            </div>
        @endif
    </div>
</li>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SCHEDULES_AFTER) }}
