<span aria-hidden="true" class="mb-3 flex min-h-36 items-center justify-center rounded-lg bg-gray-50 p-3 text-xs text-gray-800 dark:bg-white/5 dark:text-gray-100">
    <span class="w-full max-w-64 divide-y divide-gray-100 rounded-lg bg-white shadow-xs ring-1 ring-gray-950/10 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
        @if ($option === 'uptime_charts' || $option === 'component_list')
            @foreach ($option === 'uptime_charts' ? ['API', 'CDN'] : ['API', 'CDN', 'DNS'] as $service)
                @if ($option === 'uptime_charts')
                    <span class="block px-3 py-2">
                        <span class="mb-1 flex items-center justify-between">
                            <span>{{ $service }}</span>
                            <span class="tabular-nums">{{ $service === 'API' ? '99.92%' : '100%' }}</span>
                        </span>
                        <svg class="h-3 w-full fill-green-500" viewBox="0 0 178 12" preserveAspectRatio="none">
                            @for ($day = 0; $day < 30; $day++)
                                <rect x="{{ $day * 6 }}" width="4" height="12" rx="1" @class(['fill-amber-500' => $service === 'API' && $day === 29]) />
                            @endfor
                        </svg>
                    </span>
                @else
                    <span class="flex items-center justify-between gap-2 px-3 py-2">
                        {{ $service }}
                        @if ($service === 'API')
                            <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-amber-800 dark:text-amber-300">{{ __('cachet::component.status.performance_issues') }}</span>
                        @else
                            <span class="rounded-full bg-green-500/15 px-2 py-0.5 text-green-800 dark:text-green-300">{{ __('cachet::component.status.operational') }}</span>
                        @endif
                    </span>
                @endif
            @endforeach
        @else
            <span class="flex items-center justify-between gap-2 px-3 py-2 font-semibold">
                {{ $option === 'timeline' ? __('cachet::incident.timeline.recent_incidents_header') : __('cachet::component.status.performance_issues') }}
                <svg width="54" height="14" viewBox="0 0 54 14" class="shrink-0 {{ $option === 'timeline' ? 'fill-green-500' : 'fill-gray-200 dark:fill-gray-700' }}">
                    @for ($day = 0; $day < 14; $day++)
                        <rect x="{{ ($day % 7) * 8 }}" y="{{ intdiv($day, 7) * 8 }}" width="6" height="6" rx="1.5"
                            @class(['fill-amber-500' => $day === 13, 'fill-red-500' => $day === 8 && $option === 'timeline']) />
                    @endfor
                </svg>
            </span>
            <span class="flex items-center gap-2 px-3 py-2">
                @if ($option === 'timeline')
                    <span class="text-gray-500 dark:text-gray-400">12/06</span>
                @endif
                API
                <span class="ms-auto text-amber-700 dark:text-amber-300">{{ __('cachet::incident.status.investigating') }}</span>
            </span>
            @if ($option === 'timeline')
                <span class="flex items-center gap-2 px-3 py-2">
                    <span class="text-gray-500 dark:text-gray-400">07/06</span>
                    CDN
                    <span class="ms-auto text-green-700 dark:text-green-300">{{ __('cachet::incident.status.fixed') }}</span>
                </span>
            @else
                <span class="flex items-center justify-end gap-1 px-3 py-2">
                    {{ __('cachet::history.title') }}
                    <x-heroicon-m-arrow-right class="size-3" />
                </span>
            @endif
        @endif
    </span>
</span>
{{ __('cachet::settings.manage_cachet.'.$option) }}
