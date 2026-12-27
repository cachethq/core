{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_NAVIGATION_BEFORE) }}
<header data-component="header" class="status-header">
    <div data-slot="content" class="container mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:gap-4 sm:px-6 sm:py-4 lg:px-8">
        <a data-slot="brand" href="{{ route('cachet.status-page') }}" aria-label="{{ __('cachet::navigation.resources.items.status_page') }}" class="inline-flex max-w-full items-center transition hover:opacity-80">
            @if($appBanner)
                <img src="{{ Storage::disk(config('cachet.uploads.disk', 'public'))->url($appBanner) }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain" />
            @else
                <x-cachet::logomark class="size-8 min-[26rem]:hidden" />
                <x-cachet::logo class="hidden h-8 w-auto min-[26rem]:block" />
            @endif
        </a>

        <nav data-slot="navigation" class="flex max-w-full flex-wrap items-center gap-2 sm:gap-4">
            <x-cachet::theme-toggle />
            @if ($allowSubscribers && ! request()->routeIs('cachet.subscribers.create', 'cachet.subscribers.unsubscribe'))
                <a data-slot="subscribe" href="{{ route('cachet.subscribers.create') }}" class="inline-flex min-h-10 items-center whitespace-nowrap rounded-md bg-accent px-3 py-1.5 text-sm font-semibold text-accent-foreground shadow-sm ring-1 ring-accent/30 transition-shadow hover:ring-3">
                    {{ __('cachet::subscriber.status_page.subscribe.button_label') }}
                </a>
            @endif
            @if ($dashboardLoginLink)
                <a data-slot="dashboard" href="{{ Cachet\Cachet::dashboardPath() }}" class="inline-flex min-h-10 items-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-semibold text-accent-content ring-1 ring-inset ring-accent/40 transition-shadow hover:ring-accent">
                    <x-heroicon-o-squares-2x2 class="size-4 sm:hidden" aria-hidden="true" />
                    <span class="max-sm:sr-only">{{ __('filament-panels::pages/dashboard.title') }}</span>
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
