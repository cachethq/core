@props(['row'])

<div data-slot="indicators" x-data="uptimeDays({{ $row['days']->count() - 1 }})" role="group"
     aria-label="{{ __('cachet::system_status.chart_label', ['component' => $row['model']->name]) }}"
     @pointerleave="leave" @keydown="navigate" @pointercancel="hide"
     @focusout="if (!$el.contains($event.relatedTarget)) hide()"
     @resize.window.debounce="resize" @pointermove="scrub" @pointerdown="startScrub"
     style="grid-template-columns: repeat({{ $row['days']->count() }}, minmax(2px, 1fr))"
     {{ $attributes->class('hidden h-4 touch-pan-y gap-0.5 lg:grid') }}>
    @foreach ($row['days'] as $date => $status)
        <x-cachet::system-status-day :$date :$status :index="$loop->index" :last="$loop->last" :events="$row['events']->get($date, [])" />
    @endforeach
</div>
