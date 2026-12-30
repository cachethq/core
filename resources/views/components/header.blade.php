{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_NAVIGATION_BEFORE) }}
<header id="status-header" data-component="header" class="status-header">
    <div data-slot="content" class="container mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:gap-4 sm:px-6 sm:py-4 lg:px-8">
        <a data-slot="brand" href="{{ route('cachet.status-page') }}" aria-label="{{ __('cachet::navigation.resources.items.status_page') }}" class="inline-flex min-w-0 items-center gap-4">
            @if($appBanner)
                <img src="{{ Storage::disk(config('cachet.uploads.disk', 'public'))->url($appBanner) }}" alt="{{ $siteName }}" class="h-8 w-auto min-w-0 max-w-28 object-contain sm:max-w-48" />
            @else
                <x-cachet::logomark class="size-8 min-[26rem]:hidden" />
                <x-cachet::logo class="hidden h-8 w-auto min-[26rem]:block" />
            @endif
            <span class="hidden border-s border-zinc-200 ps-4 text-sm font-medium whitespace-nowrap text-zinc-600 lg:block dark:border-white/15 dark:text-zinc-300">{{ __('cachet::system_status.title') }}</span>
        </a>

        <nav data-slot="navigation" class="ms-auto flex max-w-full flex-wrap items-center gap-1.5 sm:gap-3">
            @if (! request()->routeIs('cachet.status-page.history') && ($appSettings->active_incidents_only || ! request()->routeIs('cachet.status-page')))
                <a href="{{ route('cachet.status-page.history') }}" class="hidden min-h-10 items-center text-sm font-medium underline-offset-4 hover:underline md:inline-flex">{{ __('cachet::history.title') }}</a>
            @endif
            <x-cachet::theme-toggle />
            @if ($allowSubscribers && ! request()->routeIs('cachet.subscribers.create', 'cachet.subscribers.unsubscribe'))
                <a data-slot="subscribe" href="{{ route('cachet.subscribers.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-zinc-900 px-3 text-sm font-semibold whitespace-nowrap text-white hover:bg-zinc-700 motion-safe:transition-transform motion-safe:duration-150 motion-safe:active:scale-97 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200">
                    <x-heroicon-o-envelope class="size-4 max-sm:hidden" aria-hidden="true" />
                    {{ __('cachet::subscriber.status_page.subscribe.button_label') }}
                </a>
            @endif
            @if ($dashboardLoginLink)
                <a data-slot="dashboard" href="{{ Cachet\Cachet::dashboardPath() }}" title="{{ __('filament-panels::pages/dashboard.title') }}" class="inline-flex size-10 items-center justify-center rounded-lg hover:bg-zinc-100 dark:hover:bg-white/10">
                    <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                    <span class="sr-only">{{ __('filament-panels::pages/dashboard.title') }}</span>
                </a>
                @auth
                    <form data-slot="logout" action="{{ \Cachet\Cachet::dashboardPath() }}/logout" method="POST">
                        @csrf
                        <button class="text-sm font-medium text-zinc-600 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                            {{ __('filament-panels::layout.actions.logout.label') }}
                        </button>
                    </form>
                @endauth
            @endif
        </nav>
    </div>
</header>
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_NAVIGATION_AFTER) }}
{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_BANNER) }}
