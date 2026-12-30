<x-cachet::cachet :title="__('cachet::subscriber.status_page.unsubscribe.title')" page="unsubscribe">
    <x-cachet::header />

    <main data-component="unsubscribe" data-slot="main" class="container mx-auto flex max-w-md flex-col px-4 py-10 sm:px-6">
        {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_UNSUBSCRIBE_BEFORE) }}

        <div data-slot="content" class="status-card flex flex-col gap-4 p-4 sm:p-5">
            <div class="flex flex-col gap-1.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                    {{ __('cachet::subscriber.status_page.unsubscribe.heading') }}
                </h1>
                <p class="text-sm leading-relaxed wrap-anywhere text-zinc-600 dark:text-zinc-300">
                    {{ __('cachet::subscriber.status_page.unsubscribe.body', ['email' => $subscriber->email]) }}
                </p>
            </div>

            <form data-slot="form" method="POST" action="{{ request()->fullUrl() }}" class="flex flex-wrap gap-2">
                @csrf

                <button type="submit" class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-md bg-red-700 px-3 py-1.5 text-sm font-semibold text-white transition-colors hover:bg-red-800">
                    {{ __('cachet::subscriber.status_page.unsubscribe.button') }}
                </button>

                <a data-slot="navigation" href="{{ route('cachet.status-page') }}" class="status-page-link">
                    {{ __('cachet::subscriber.status_page.unsubscribe.cancel') }}
                </a>
            </form>
        </div>

        {{ \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::STATUS_PAGE_UNSUBSCRIBE_AFTER) }}
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
