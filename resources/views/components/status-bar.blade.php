{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_BEFORE) }}
<div {{ $attributes->merge(['data-component' => 'status-summary', 'data-status' => $status->name])->class(['status-summary']) }}>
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

        @if ($lastUpdated)
            <span data-slot="last-updated" class="block px-4 pt-1.5 pb-2.5 text-sm text-zinc-600 dark:text-(--status-muted)">
                {{ __('cachet::component.last_updated', ['timestamp' => $lastUpdated->diffForHumans()]) }}
            </span>
        @endif
    </div>
</div>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_STATUS_SUMMARY_AFTER) }}
