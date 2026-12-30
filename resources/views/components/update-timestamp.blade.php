@props(['timestamp', 'previous' => null, 'elapsedLabel' => 'cachet::cachet.duration_later'])

<div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400">
    <x-cachet::timestamp :timestamp="$timestamp" />
    @if ($previous && $timestamp->gt($previous))
        <span data-slot="elapsed">({{ __($elapsedLabel, ['duration' => $timestamp->diffForHumans($previous, \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) }})</span>
    @endif
</div>
