@use('Cachet\Enums\ComponentStatusEnum')
@props(['components'])

@if ($components->isNotEmpty())
    <section data-component="affected-components" aria-labelledby="affected-components-title" class="status-card flex flex-col gap-1 px-4 py-3">
        <h2 id="affected-components-title" data-slot="title" class="font-semibold text-zinc-900 dark:text-zinc-100">
            {{ __('cachet::incident.affected_components_header') }}
        </h2>

        <ul data-slot="list" class="divide-y divide-zinc-900/5 dark:divide-white/10">
            @foreach ($components as $component)
                @php($impact = $component->pivot->component_status ?? ComponentStatusEnum::unknown)
                {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENTS_BEFORE) }}
                <li data-component="component" data-component-id="{{ $component->getKey() }}" class="grid grid-cols-1 items-start gap-1 py-2.5 last:pb-0 sm:grid-cols-[minmax(0,1fr)_fit-content(45%)] sm:gap-3">
                    <div class="flex min-w-0 flex-col gap-1">
                        <x-cachet::system-status-component-name :model="$component" />
                        @if (app(\Cachet\Settings\AppSettings::class)->show_component_tags && $component->tags->isNotEmpty())
                            <div data-slot="tags" class="flex flex-wrap gap-1.5">
                                @foreach ($component->tags as $tag)
                                    <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <span class="inline-flex items-start gap-1.5 text-xs leading-5 text-zinc-700 sm:justify-self-end dark:text-zinc-300">
                        @svg($impact->getIcon(), 'mt-0.5 size-4 shrink-0 '.$impact->getTextColorClasses(), ['aria-hidden' => 'true'])
                        <span class="min-w-0 wrap-anywhere">{{ $impact->getLabel() }}</span>
                    </span>
                </li>
                {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENTS_AFTER) }}
            @endforeach
        </ul>
    </section>
@endif
