@if ($componentGroups->isNotEmpty() || $ungroupedComponents->isNotEmpty())
    <div data-component="component-list" class="status-components group relative">
        <ul data-slot="list" class="divide-y divide-zinc-900/5 dark:divide-white/10">
            @foreach ($componentGroups as $componentGroup)
                <x-cachet::component-group :component-group="$componentGroup" />
            @endforeach

            @foreach ($ungroupedComponents as $component)
                <x-cachet::component :component="$component" />
            @endforeach
        </ul>
    </div>
@endif
