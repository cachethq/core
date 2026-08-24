@props(['componentGroup' => null])

{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENT_GROUPS_BEFORE) }}
@php($showComponentGroupStatus = app(\Cachet\Settings\AppSettings::class)->show_component_group_status)
<li data-component="component-group" data-component-group-id="{{ $componentGroup->getKey() }}" x-data x-disclosure @if ($componentGroup->isExpanded(auth()->user())) default-open @endif>
    <button data-slot="trigger" x-disclosure:button class="flex w-full flex-col items-start gap-2 px-4 py-3 text-left transition hover:bg-zinc-50/60 dark:hover:bg-white/[0.02] sm:flex-row sm:items-center sm:justify-between sm:gap-3">
        <div class="flex max-w-full min-w-0 items-center gap-1.5">
            <span data-slot="indicator" class="shrink-0 text-zinc-400 dark:text-zinc-500">
                <x-heroicon-m-chevron-right ::class="$disclosure.isOpen && 'rotate-90'" class="size-3.5 transition" />
            </span>
            <h2 data-slot="title" class="font-semibold tracking-tight wrap-anywhere text-zinc-900 dark:text-zinc-100">
                {{ $componentGroup->name }}
            </h2>
        </div>

        @if ($showComponentGroupStatus)
            @php($groupStatus = $componentGroup->worstComponentStatus())
            @php($openIncidentCount = $componentGroup->openIncidentCount())
            <span data-slot="status" class="shrink-0 text-sm font-semibold tracking-tight {{ $groupStatus->getTextColorClasses() }}">
                {{ $groupStatus->getLabel() }}
                @if ($openIncidentCount > 0)
                    <span aria-hidden="true">·</span>
                    {{ trans_choice('cachet::component_group.incident_count', $openIncidentCount) }}
                @endif
            </span>
        @else
            <span data-slot="status" class="shrink-0 text-sm font-semibold tracking-tight text-zinc-600 dark:text-zinc-300">
                {{ trans_choice('cachet::component_group.incident_count', $componentGroup->openIncidentCount()) }}
            </span>
        @endif
    </button>

    <div data-slot="content" x-disclosure:panel x-collapse class="border-t border-zinc-900/5 dark:border-white/10">
        <ul data-slot="list" class="divide-y divide-zinc-900/5 dark:divide-white/10">
            @foreach ($componentGroup->components as $component)
                <x-cachet::component :component="$component" :nested="true" />
            @endforeach
        </ul>
    </div>
</li>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENT_GROUPS_AFTER) }}
