{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_BEFORE) }}
<div {{ $attributes->merge(['data-component' => 'status-summary', 'data-status' => $status->name])->class(['status-summary']) }}>
    <div data-slot="content" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3" role="status" aria-live="polite">
        <div data-slot="status" class="flex items-center gap-3">
        <span data-slot="indicator" class="status-summary__icon">
            {{ \Filament\Support\generate_icon_html(
                $status->getIcon(),
                attributes: new \Illuminate\View\ComponentAttributeBag([
                    'class' => 'size-5 shrink-0',
                ]),
            ) }}
        </span>
            @if ($isHeading)
                <h1 data-slot="title" class="text-base font-semibold tracking-tight text-zinc-900 dark:text-(--status-heading)">{{ $status->getLabel() }}</h1>
            @else
                <p data-slot="title" class="text-base font-semibold tracking-tight text-zinc-900 dark:text-(--status-heading)">{{ $status->getLabel() }}</p>
            @endif
        </div>

        @if ($lastUpdated)
            <span data-slot="last-updated" class="text-xs font-medium text-zinc-600 dark:text-(--status-muted)">
                {{ __('cachet::component.last_updated', ['timestamp' => $lastUpdated->diffForHumans()]) }}
            </span>
        @endif
    </div>
</div>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_AFTER) }}
