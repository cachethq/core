@use('Cachet\Enums\ComponentStatusEnum')
@props([
    'date',
    'status',
    'index',
    'last',
    'events' => [],
])

@php
    $status ??= ComponentStatusEnum::unknown;
    $noData = $status === ComponentStatusEnum::unknown;
    $label = $noData ? __('cachet::system_status.no_data') : $status->getLabel();
@endphp

<span data-component="system-status-day"
      x-data="{ get tooltipOpen() { return shown === {{ $index }} } }"
      @pointerenter="if ($event.pointerType === 'mouse') show({{ $index }}, true)"
      class="relative min-w-0">
    <button type="button" x-ref="anchor" tabindex="{{ $last ? 0 : -1 }}" :tabindex="current === {{ $index }} ? 0 : -1"
            @focus="if ($el.matches(':focus-visible')) select({{ $index }})" @click="select({{ $index }})"
            aria-label="{{ Carbon\Carbon::parse($date)->format('M j, Y') }}: {{ $label }}"
            @if ($events) aria-description="{{ implode('; ', array_column($events, 'label')) }}" @endif
            :class="{ 'relative z-10 outline-2 outline-offset-1 outline-zinc-900 dark:outline-white': tooltipOpen }"
            class="block h-full w-full rounded-sm {{ match ($status) { ComponentStatusEnum::operational => 'bg-emerald-500', ComponentStatusEnum::major_outage => 'bg-red-500', ComponentStatusEnum::unknown => 'bg-zinc-100 dark:bg-zinc-800', default => 'bg-amber-400' } }}"></button>
    <template x-if="tooltipOpen">
        <template x-teleport="body">
            <span x-anchor.top.offset.8="$refs.anchor"
                  role="tooltip"
                  class="status-tooltip pointer-events-none z-30 w-72 text-left">
                <time datetime="{{ $date }}" class="block opacity-80">{{ Carbon\Carbon::parse($date)->format('D, M j, Y') }}</time>
                <span class="mt-2 block space-y-2">
                    @forelse ($events as $event)
                        <span class="flex items-start gap-2">
                            @svg($event['icon'], 'mt-0.5 size-4 shrink-0 '.$event['status']->getTextColorClasses(), ['data-event-icon' => $event['icon'], 'aria-hidden' => 'true'])
                            <span class="min-w-0 break-words">{{ $event['label'] }}</span>
                        </span>
                    @empty
                        <span class="flex items-start gap-2">
                            @svg($status->getIcon(), 'mt-0.5 size-4 shrink-0 '.$status->getTextColorClasses(), ['aria-hidden' => 'true'])
                            <span class="min-w-0 break-words">
                                {{ match (true) {
                                    $noData => __('cachet::system_status.no_data_description'),
                                    $status === ComponentStatusEnum::operational => __('cachet::system_status.no_activity'),
                                    default => __('cachet::system_status.status_continued', ['status' => $label]),
                                } }}
                            </span>
                        </span>
                    @endforelse
                </span>
            </span>
        </template>
    </template>
</span>
