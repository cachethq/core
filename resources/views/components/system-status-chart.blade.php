@props(['row', 'compactDays'])

<div data-slot="indicators" x-data="uptimeDays({{ $row['days']->count() - 1 }})" role="group"
     aria-label="{{ __('cachet::system_status.chart_label', ['component' => $row['model']->name]) }}"
     @pointerleave="leave" @keydown="navigate" @pointercancel="hide"
     @focusout="if (!$el.contains($event.relatedTarget)) hide()"
     @resize.window.debounce="resize" @pointermove="scrub" @pointerdown="startScrub"
     {{ $attributes->class('grid h-6 touch-pan-y grid-flow-col auto-cols-fr gap-0.75 sm:gap-px lg:h-4 lg:gap-0.5') }}>
    @foreach ($row['days'] as $date => $status)
        <x-cachet::system-status-day :$date :$status :index="$loop->index" :last="$loop->last" :events="$row['events']->get($date, [])" :compact="$loop->remaining < $compactDays" />
    @endforeach
</div>
