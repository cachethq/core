@props(['component'])

<div data-slot="description" x-data x-popover class="relative flex shrink-0 items-center">
    <button type="button" x-ref="anchor" x-popover:button
            aria-label="{{ __('cachet::component.description_label', ['component' => $component->name]) }}"
            {{ $attributes->class('inline-flex items-center justify-center rounded-full text-zinc-400 transition hover:text-zinc-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent dark:text-zinc-500 dark:hover:text-zinc-200') }}>
        <x-heroicon-o-information-circle class="size-4" />
    </button>
    <template x-teleport="body">
        <div x-popover:panel x-cloak x-transition.opacity x-anchor.top.offset.8="$refs.anchor" class="status-tooltip z-30 w-max [&_a]:underline [&_a]:underline-offset-2">
            {!! $component->formattedDescription() !!}
        </div>
    </template>
</div>
