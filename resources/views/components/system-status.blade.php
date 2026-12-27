{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_BEFORE) }}
@php($showComponentGroupStatus = app(\Cachet\Settings\AppSettings::class)->show_component_group_status)
<section data-component="system-status" class="status-overview">
    <header class="status-overview__masthead min-h-0 flex-wrap gap-1 px-4 py-3">
        <h2 data-slot="title" class="font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ __('cachet::system_status.title') }}</h2>
        <p class="text-right text-xs text-zinc-600 lg:text-sm dark:text-zinc-400">
            <time class="sm:hidden" datetime="{{ $compactFrom->toDateString() }}">{{ $compactFrom->format('M j') }}</time>
            <time class="hidden sm:inline" datetime="{{ $from->toDateString() }}">{{ $from->format('M j') }}</time>
            <span aria-hidden="true">–</span>
            <time datetime="{{ $to->toDateString() }}">{{ $to->format('M j, Y') }}</time>
        </p>
    </header>

    <div class="divide-y divide-zinc-900/5 dark:divide-white/10">
        @foreach ($groups as $group)
            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_GROUP_BEFORE) }}
            <div data-component="system-status-group" data-component-group-id="{{ $group['model']->getKey() }}" x-data x-disclosure @if ($group['expanded']) default-open @endif>
                <button data-slot="trigger" x-disclosure:button class="w-full px-4 py-3 text-left transition hover:bg-zinc-50/60 dark:hover:bg-white/[0.02]">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <span class="flex min-w-0 items-center gap-2">
                            @if ($showComponentGroupStatus)
                                <span x-show="! $disclosure.isOpen" class="flex shrink-0">
                                    @svg($group['status']->getIcon(), 'size-4 shrink-0 '.$group['status']->getTextColorClasses(), [
                                        'data-slot' => 'status-icon',
                                        'aria-label' => $group['status']->getLabel(),
                                    ])
                                </span>
                            @endif
                            <span class="min-w-0 font-semibold wrap-anywhere text-zinc-900 dark:text-zinc-100">{{ $group['model']->name }}</span>
                            <x-heroicon-m-chevron-down ::class="$disclosure.isOpen && 'rotate-180'" class="size-3.5 shrink-0 text-zinc-400 transition" />
                            <span class="hidden shrink-0 text-sm text-zinc-500 dark:text-zinc-400 lg:inline">{{ trans_choice('cachet::system_status.component_count', $group['components']->count(), ['count' => $group['components']->count()]) }}</span>
                        </span>
                        <span x-show="! $disclosure.isOpen" class="flex max-w-full flex-wrap items-center gap-x-3 gap-y-1">
                            @if ($showComponentGroupStatus)
                                <span class="text-xs text-zinc-700 dark:text-zinc-300">{{ $group['status']->getLabel() }}</span>
                            @endif
                            <x-cachet::system-status-uptime :row="$group" />
                        </span>
                    </div>
                </button>
                <x-cachet::system-status-chart :row="$group" :$compactDays x-show="! $disclosure.isOpen" class="mx-4 mb-3" />

                {{-- Avoid reflowing the component history grids on every frame of a height animation. --}}
                <div data-slot="content" x-disclosure:panel class="border-t border-zinc-900/5 bg-zinc-50/40 dark:border-white/10 dark:bg-white/[0.02]">
                    <div class="divide-y divide-zinc-900/5 dark:divide-white/10">
                        @foreach ($group['components'] as $componentRow)
                            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_COMPONENT_BEFORE) }}
                            <x-cachet::system-status-component :row="$componentRow" :$compactDays />
                            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_COMPONENT_AFTER) }}
                        @endforeach
                    </div>
                </div>
            </div>
            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_GROUP_AFTER) }}
        @endforeach

        @foreach ($ungroupedComponents as $componentRow)
            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_COMPONENT_BEFORE) }}
            <x-cachet::system-status-component :row="$componentRow" :$compactDays />
            {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_COMPONENT_AFTER) }}
        @endforeach
    </div>
</section>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_SYSTEM_STATUS_AFTER) }}
