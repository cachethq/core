@use('Cachet\Enums\IncidentStatusEnum')
@php
    $start = ($incident ? $event->timestamp : $event->scheduled_at)?->copy()->locale(app()->getLocale());
    $state = $incident ? ($event->status ?? IncidentStatusEnum::unknown) : null;
@endphp
<a href="{{ route($route, $params) }}" class="flex flex-col gap-1 px-4 py-3 sm:py-3.5 hover:bg-zinc-100 focus-visible:outline-offset-[-2px] dark:hover:bg-white/5">
    <span class="flex items-center justify-between gap-3 text-base font-semibold tracking-tight wrap-anywhere text-zinc-900 dark:text-zinc-100">
        {{ $event->name }}
        <x-heroicon-m-chevron-right class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400" aria-hidden="true" />
    </span>
    @if (filled($summary))
        <span class="line-clamp-2 text-sm wrap-anywhere">{{ str($summary)->squish() }}</span>
    @endif
    <span class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs sm:gap-x-2">
        <span class="inline-flex items-center gap-1.5">
            <span aria-hidden="true" data-state="{{ $state?->name ?? 'maintenance' }}" class="size-2 rounded-full"></span>
            {{ $state?->getLabel() ?? __('cachet::history.maintenance') }}
        </span>
        @if ($activeMaintenance && $event->completed_at)
            <span class="sm:hidden">· {{ __('cachet::system_status.ends_in', ['duration' => $event->completed_at->copy()->locale(app()->getLocale())->shortAbsoluteDiffForHumans()]) }}</span>
            <span class="hidden sm:inline"><span aria-hidden="true" class="mr-2">·</span>{{ __('cachet::schedule.expected_end') }} <x-cachet::timestamp :timestamp="$event->completed_at" /></span>
        @elseif ($start && ! $start->isFuture())
            <span aria-hidden="true">·</span>
            <x-cachet::timestamp :timestamp="$start">
                <span class="sm:hidden">{{ $start->shortAbsoluteDiffForHumans() }}</span>
                <span class="hidden sm:inline">{{ __('cachet::system_status.ongoing_for', ['duration' => $start->diffForHumans(null, \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) }}</span>
            </x-cachet::timestamp>
        @endif
        @if ($event->components->isNotEmpty())
            <span @class(['min-w-0 wrap-anywhere sm:hidden', 'max-[24rem]:basis-full' => $activeMaintenance])>
                <span aria-hidden="true" @class(['max-[24rem]:hidden' => $activeMaintenance])>·</span>
                {{ $event->components->first()->name }}
                @if ($event->components->count() > 1)
                    +{{ $event->components->count() - 1 }}
                @endif
            </span>
            <span class="hidden min-w-0 wrap-anywhere sm:inline"><span aria-hidden="true" class="mr-2">·</span>{{ __('cachet::system_status.affects', ['components' => $event->components->pluck('name')->join(', ', ' '.__('cachet::cachet.and').' ')]) }}</span>
        @endif
    </span>
</a>
