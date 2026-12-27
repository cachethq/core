@php
    $displayTimestamp = $appSettings->timezone === '-' ? $timestamp : $timestamp->avoidMutation()->timezone($appSettings->timezone);
    $format = $timeOnly && $appSettings->timezone !== '-' ? 'g:i A T' : 'D, M j, Y g:i A T';
@endphp

<span data-component="timestamp"
      x-data="statusTooltip" x-bind="trigger" x-id="['timestamp-tip']"
      x-init="const link = $el.closest('a'); if (link) { link.addEventListener('focus', () => { if ($el.offsetWidth) show() }); link.addEventListener('blur', () => hide()) }"
      class="relative inline-flex">
    @if ($slot->isNotEmpty())
        <time data-slot="value" x-ref="anchor" datetime="{{ $timestamp->toW3cString() }}">{{ $slot }}</time>
    @else
        <time data-slot="value" x-ref="anchor" :tabindex="$el.closest('a') ? null : 0" :aria-describedby="$id('timestamp-tip')" datetime="{{ $timestamp->toW3cString() }}" x-text="new Date(@js($timestamp)).toLocaleString(undefined, { @if(! $timeOnly || $appSettings->timezone === '-')year: 'numeric', month: 'short', day: 'numeric', @endif hour: 'numeric', minute: 'numeric', timeZoneName: 'short'@if($appSettings->timezone !== '-'), timeZone: '{{ $appSettings->timezone }}'@endif })">{{ $displayTimestamp->format($format) }}</time>
    @endif

    <template x-teleport="body">
        <span data-slot="tooltip" role="tooltip" :id="$id('timestamp-tip')" x-show="shown" x-cloak
              x-anchor.bottom.offset.8="$refs.anchor" class="status-tooltip pointer-events-none z-30 w-max">
            {{ $timestamp->diffForHumans() }}
            <span class="block">{{ $timestamp->avoidMutation()->utc()->format('Y-m-d H:i') }} UTC</span>
        </span>
    </template>
</span>
