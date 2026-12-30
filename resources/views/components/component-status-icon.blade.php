@props(['status'])

<span x-data="statusTooltip" x-bind="trigger" class="inline-flex shrink-0">
    <button type="button" data-slot="status-icon" aria-label="{{ $status->getLabel() }}" x-ref="anchor"
            class="inline-flex size-6 items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-accent">
        @svg($status->getIcon(), 'size-4 '.$status->getTextColorClasses(), ['aria-hidden' => 'true'])
    </button>
    <template x-if="shown">
        <template x-teleport="body">
            <span x-anchor.top.offset.8="$refs.anchor" role="tooltip" class="status-tooltip pointer-events-none z-30 w-max">
                {{ $status->getLabel() }}
            </span>
        </template>
    </template>
</span>
