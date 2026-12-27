<span data-component="timestamp"
      x-data="statusTooltip" x-bind="trigger" x-id="['timestamp-tip']"
      class="relative inline-flex">
    <time data-slot="value" x-ref="anchor" tabindex="0" :aria-describedby="$id('timestamp-tip')" datetime="{{ $timestamp->toW3cString() }}" x-text="new Date(@js($timestamp)).toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: 'numeric', timeZoneName: 'short'@if($appSettings->timezone !== '-'), timeZone: '{{ $appSettings->timezone }}'@endif })"></time>

    <template x-teleport="body">
        <span data-slot="tooltip" role="tooltip" :id="$id('timestamp-tip')" x-show="shown" x-cloak
              x-anchor.bottom.offset.8="$refs.anchor" class="status-tooltip pointer-events-none z-30 w-max">
            {{ $timestamp->diffForHumans() }}
            <span class="block">{{ $timestamp->avoidMutation()->utc()->format('Y-m-d H:i') }} UTC</span>
        </span>
    </template>
</span>
