{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENTS_BEFORE) }}
<li data-component="component" data-component-id="{{ $component->getKey() }}" class="relative px-4 py-3 transition hover:bg-zinc-50/60 dark:hover:bg-white/[0.02]">
    <div data-slot="content" class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
        <div class="flex max-w-full min-w-0 flex-wrap items-center gap-1.5">
            <div class="flex min-w-0 items-center gap-1.5">
                @if ($nested ?? false)
                    <h3 data-slot="title" class="tracking-tight wrap-anywhere text-zinc-600 dark:text-zinc-300">
                        @if($component->formattedLink())
                            <a href="{{ $component->formattedLink() }}" target="_blank" rel="nofollow noopener" class="before:absolute before:inset-0 before:content-['']">{{ $component->name }}</a>
                        @else
                            {{ $component->name }}
                        @endif
                    </h3>
                @else
                    <h2 data-slot="title" class="font-semibold tracking-tight wrap-anywhere text-zinc-900 dark:text-zinc-100">
                        @if($component->formattedLink())
                            <a href="{{ $component->formattedLink() }}" target="_blank" rel="nofollow noopener" class="before:absolute before:inset-0 before:content-['']">{{ $component->name }}</a>
                        @else
                            {{ $component->name }}
                        @endif
                    </h2>
                @endif

                @if($component->description)
                    <x-cachet::component-description :$component class="size-10" />
                @endif
            </div>

            @if (app(\Cachet\Settings\AppSettings::class)->show_component_tags && $component->tags->isNotEmpty())
                <div data-slot="tags" class="flex min-w-0 flex-wrap gap-1.5 wrap-anywhere">
                    @foreach ($component->tags as $tag)
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $tag->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        @unless ($hideStatus ?? false)
            <div x-data="statusTooltip" x-bind="trigger"
                 data-slot="status"
                 class="relative shrink-0">
                <div x-ref="badgeAnchor">
                    @if ($component->impacting_incident)
                        <a href="{{ route('cachet.status-page.incident', [$component->impacting_incident]) }}" aria-describedby="component-{{ $component->id }}-updated" class="inline-flex text-sm font-semibold tracking-tight {{ $component->latest_status->getTextColorClasses() }}">
                            {{ $component->latest_status->getLabel() }}
                        </a>
                    @else
                        <span tabindex="0" aria-describedby="component-{{ $component->id }}-updated" class="text-sm font-semibold tracking-tight {{ $component->latest_status->getTextColorClasses() }}">{{ $component->latest_status->getLabel() }}</span>
                    @endif
                </div>

                <template x-teleport="body">
                    <div x-show="shown"
                         id="component-{{ $component->id }}-updated"
                         role="tooltip"
                         x-cloak
                         x-anchor.top.offset.8="$refs.badgeAnchor"
                         class="status-tooltip pointer-events-none z-30 w-max">
                        {{ __('cachet::component.last_updated', ['timestamp' => $component->updated_at]) }}
                    </div>
                </template>
            </div>
        @endunless
    </div>
</li>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_COMPONENTS_AFTER) }}
