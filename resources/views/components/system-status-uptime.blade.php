@props(['row'])

<span class="shrink-0 text-xs text-zinc-600 tabular-nums sm:hidden dark:text-zinc-400">
    @if ($row['compact']['uptime'] === null)
        {{ __('cachet::system_status.no_data') }}
    @else
        <span aria-hidden="true">{{ number_format($row['compact']['uptime'], 2) }}%</span>
        <span class="sr-only">{{ __('cachet::system_status.uptime', ['uptime' => number_format($row['compact']['uptime'], 2)]) }}</span>
    @endif
</span>
<span class="hidden shrink-0 text-sm text-zinc-500 tabular-nums sm:inline dark:text-zinc-400">{{ $row['full']['uptime'] === null ? __('cachet::system_status.no_data') : __('cachet::system_status.uptime', ['uptime' => number_format($row['full']['uptime'], 2)]) }}</span>
