{{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_NAVIGATION_BEFORE) }}
<header data-component="header" class="status-header">
    <div data-slot="content" class="container mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
        <a data-slot="brand" href="{{ route('cachet.status-page') }}" aria-label="{{ __('cachet::navigation.resources.items.status_page') }}" class="inline-flex items-center transition hover:opacity-80">
            @if($appBanner)
                <img src="{{ Storage::disk(config('cachet.uploads.disk', 'public'))->url($appBanner) }}" alt="{{ $siteName }}" class="h-8 w-auto" />
            @else
                <x-cachet::logo class="h-8 w-auto" />
            @endif
        </a>

        <nav data-slot="navigation" class="flex items-center gap-3 sm:gap-4">
            @if ($allowSubscribers && ! request()->routeIs('cachet.subscribers.create', 'cachet.subscribers.unsubscribe'))
                <a data-slot="subscribe" href="{{ route('cachet.subscribers.create') }}" class="inline-flex min-h-10 items-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-semibold text-accent-content ring-1 ring-inset ring-accent/40 transition-shadow hover:ring-accent">
                    {{ __('cachet::subscriber.status_page.subscribe.button_label') }}
                </a>
            @endif
            <x-cachet::theme-toggle />
            @if ($dashboardLoginLink)
                <a data-slot="dashboard" href="{{ Cachet\Cachet::dashboardPath() }}" class="inline-flex min-h-10 items-center whitespace-nowrap rounded-md bg-accent px-3 py-1.5 text-sm font-semibold text-accent-foreground shadow-sm ring-1 ring-accent/30 transition-shadow hover:ring-3">
                    {{ __('filament-panels::pages/dashboard.title') }}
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
