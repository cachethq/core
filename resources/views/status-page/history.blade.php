<x-cachet::cachet :title="__('cachet::history.title')" page="history">
    <x-cachet::header />

    <main data-slot="main" class="container mx-auto flex max-w-5xl flex-col gap-6 px-4 py-10 sm:px-6 lg:px-8" x-data="statusHistory(@js($filtered))">
        <div class="flex flex-col gap-2">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ __('cachet::history.title') }}</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('cachet::history.description') }}</p>
        </div>

        @if ($groups->isNotEmpty())
            <div class="flex flex-col gap-3">
                <details x-ref="filters" class="status-card overflow-hidden" @keydown.escape.stop="closeFilters">
                    <summary x-ref="filter" class="cursor-pointer px-4 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-50 focus-visible:rounded-lg focus-visible:outline-offset-[-2px] dark:text-zinc-100 dark:hover:bg-white/5">
                        {{ __('cachet::history.filter_components') }}
                    </summary>

                    <form method="get" action="{{ route('cachet.status-page.history') }}" x-ref="form" @change="if ($event.target.type === 'checkbox') filter()" @submit.prevent="filter" class="flex flex-col gap-3 border-t border-zinc-900/5 p-4 dark:border-white/10">
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('cachet::history.match_any') }}</p>
                        @if ($groups->sum(fn ($components) => $components->count()) > 12)
                            <label x-cloak class="flex flex-col gap-1 text-sm font-medium">
                                {{ __('cachet::history.search_components') }}
                                <input type="search" x-model="search" class="rounded-md border-zinc-300 bg-transparent text-sm dark:border-zinc-600" />
                            </label>
                            <p x-cloak x-show="search && !hasMatches" class="text-sm">{{ __('cachet::history.no_components') }}</p>
                        @endif

                        <div class="grid max-h-64 gap-4 overflow-y-auto sm:grid-cols-2">
                            @foreach ($groups as $components)
                                <fieldset x-show="
                                    ! search ||
                                        Array.from($el.querySelectorAll('input')).some((input) =>
                                            matches(input.dataset.name),
                                        )
                                " class="flex min-w-0 flex-col">
                                    <legend class="mb-1 max-w-full wrap-anywhere text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                        {{ $components->first()->group?->name ?? __('cachet::history.other_components') }}
                                    </legend>

                                    @foreach ($components as $component)
                                        <label x-show="matches($el.querySelector('input').dataset.name)" class="flex min-h-9 cursor-pointer items-center gap-2 rounded-md px-2 text-sm wrap-anywhere hover:bg-zinc-50 dark:hover:bg-white/5">
                                            <input type="checkbox" name="components[]" value="{{ $component->id }}" data-name="{{ $component->name }}" @checked(in_array($component->id, $selected, true)) class="text-accent focus:ring-accent rounded border-zinc-300 dark:border-zinc-600 dark:bg-zinc-800" />
                                            {{ $component->name }}
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endforeach
                        </div>

                        <button type="submit" x-show="false" class="status-page-link self-start">{{ __('cachet::history.apply') }}</button>
                        <div x-cloak class="flex items-center justify-between gap-3 sm:hidden">
                            <p class="text-xs text-zinc-600 dark:text-zinc-400" x-text="loading ? @js(__('cachet::history.loading')) : resultCount">{{ trans_choice('cachet::history.result_count', $events->count()) }}</p>
                            <button type="button" @click="closeFilters" class="status-page-link">{{ __('cachet::history.done') }}</button>
                        </div>
                    </form>
                </details>
                <div @if (! $filtered) hidden @endif :hidden="!filtered" class="flex flex-wrap items-center gap-2 text-sm">
                    <span x-ref="selection" class="contents">
                        @foreach ($selectedNames as $name)
                            <span class="rounded-md bg-zinc-900/5 px-2 py-1 wrap-anywhere dark:bg-white/10">{{ $name }}</span>
                        @endforeach
                    </span>
                    <a href="{{ route('cachet.status-page.history') }}" @click.prevent="clear" x-ref="clear" class="font-semibold underline underline-offset-2">{{ __('cachet::history.clear') }}</a>
                </div>
            </div>
        @elseif ($filtered)
            <a href="{{ route('cachet.status-page.history') }}" class="self-start text-sm font-semibold underline underline-offset-2">{{ __('cachet::history.clear') }}</a>
        @endif

        <div class="relative">
            <p role="status" x-ref="announcement" class="sr-only"></p>
            <p x-cloak x-show="loading" class="absolute top-0 right-0 text-xs text-zinc-600 dark:text-zinc-400">{{ __('cachet::history.loading') }}</p>
            <div x-ref="results" role="region" aria-label="{{ __('cachet::history.title') }}" :aria-busy="loading" class="flex flex-col gap-4">
                @fragment('results')
                    <p data-result-count class="text-xs text-zinc-600 dark:text-zinc-400">{{ trans_choice('cachet::history.result_count', $events->count()) }}</p>
                    @forelse ($days as $date => $day)
                        <section class="flex flex-col gap-2">
                            @if ($date !== '')
                                <h2 class="text-sm font-semibold text-zinc-600 dark:text-zinc-400">
                                    <time datetime="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->isoFormat('LL') }}</time>
                                </h2>
                            @endif
                            <ul role="list" class="flex flex-col gap-2">
                                @foreach ($day as $event)
                                    <x-cachet::history-event :$event :$detailQuery />
                                @endforeach
                            </ul>
                        </section>
                    @empty
                        <p class="status-card p-4 text-sm">{{ __('cachet::history.' . ($filtered ? 'no_matches' : 'empty')) }}</p>
                    @endforelse

                    @if ($events->hasPages())
                        <nav aria-label="{{ __('cachet::history.title') }}" class="text-accent-content flex items-center gap-4 text-sm font-semibold">
                            @if ($events->previousPageUrl())
                                <a href="{{ $events->previousPageUrl() }}" class="status-page-link">{{ __('cachet::history.newer') }}</a>
                            @endif

                            @if ($events->nextPageUrl())
                                <a href="{{ $events->nextPageUrl() }}" class="status-page-link">{{ __('cachet::history.older') }}</a>
                            @endif
                        </nav>
                    @endif
                @endfragment
            </div>
        </div>

        <a href="{{ route('cachet.status-page') }}" class="status-page-link self-center">
            <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
            {{ __('cachet::cachet.back_status') }}
        </a>
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
