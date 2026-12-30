{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_BEFORE) }}
<div {{ $attributes->merge(['data-component' => 'status-summary', 'data-status' => $status->name])->class(['status-summary', 'status-combined' => $events !== null]) }}>
    <div data-slot="content">
        <div data-slot="status" role="status" class="flex items-center gap-2.5 px-4 py-3 text-zinc-900 dark:text-(--status-heading)">
            <span data-slot="indicator" aria-hidden="true" class="shrink-0">
                {{ \Filament\Support\generate_icon_html(
                    $status->getIcon(),
                    attributes: new \Illuminate\View\ComponentAttributeBag([
                        'class' => 'size-4',
                    ]),
                ) }}
            </span>
            @if ($isHeading)
                <h1 data-slot="title" class="text-base font-semibold tracking-tight">{{ $status->getLabel() }}</h1>
            @else
                <p data-slot="title" class="text-base font-semibold tracking-tight">{{ $status->getLabel() }}</p>
            @endif
        </div>

        @if ($events?->isNotEmpty())
            @if ($events->count() > 1 && ($affected = $events->pluck('components')->collapse()->unique('id'))->isNotEmpty())
                <ul data-slot="affected-services" aria-label="{{ __('cachet::incident.affected_components_header') }}" class="hidden flex-wrap gap-1.5 px-4 pt-3 sm:flex">
                    @foreach ($affected as $component)
                        <li class="rounded-md border border-zinc-900/10 bg-zinc-50 px-2 py-0.5 text-xs font-medium wrap-anywhere dark:border-white/10 dark:bg-white/5">{{ $component->name }}</li>
                    @endforeach
                </ul>
            @endif
            <ul class="divide-y divide-zinc-900/5 dark:divide-white/10">
                @foreach ($events as $event)
                    <x-cachet::status-event :$event :combined="true" />
                @endforeach
            </ul>
        @endif

        @if ($lastUpdated || ($showHistory && $events !== null))
            <div @class(['flex flex-wrap items-center gap-x-2 gap-y-1 px-4 text-xs sm:gap-x-4', 'md:hidden' => ! $lastUpdated, 'border-t border-zinc-900/5 py-2 dark:border-white/10' => $events?->isNotEmpty(), 'pt-1.5 pb-2.5 sm:text-sm' => ! $events?->isNotEmpty()])>
                @if ($lastUpdated)
                    <span data-slot="last-updated" class="text-zinc-600 dark:text-(--status-muted)">
                        {{ __('cachet::component.last_updated', ['timestamp' => $lastUpdated->diffForHumans()]) }}
                    </span>
                @endif
                @if ($showHistory && $events !== null)
                    <a href="{{ route('cachet.status-page.history') }}" class="ml-auto inline-flex min-h-6 items-center gap-1 font-medium text-zinc-700 underline underline-offset-2 hover:text-zinc-900 md:hidden dark:text-zinc-300 dark:hover:text-zinc-100">
                        {{ __('cachet::history.title') }}
                        <x-heroicon-m-arrow-right class="hidden size-3.5 sm:block" aria-hidden="true" />
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_AFTER) }}
