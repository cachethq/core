@php($footerHook = \Cachet\Facades\CachetView::renderHook(\Cachet\View\RenderHook::FOOTER))

@if ($showSupport || $showTimezone || (string) $footerHook !== '')
    <footer data-component="footer" class="mt-auto">
        <div data-slot="content" class="container mx-auto max-w-5xl px-4 pb-8 text-center text-xs text-zinc-600 sm:px-6 lg:px-8 dark:text-zinc-400">
            <div class="flex flex-col items-center justify-between gap-2 border-t border-zinc-900/10 pt-5 sm:flex-row sm:flex-wrap sm:gap-4 dark:border-white/10">
                @if ($showSupport)
                    <div data-slot="support" class="inline-flex items-center gap-1 tracking-tight">
                        <span>{{ __('cachet::cachet.powered_by') }}</span>
                        <a href="https://cachethq.io" title="{{ __('cachet::cachet.open_source_status_page') }}" rel="noopener" class="inline-flex items-center gap-2 font-semibold text-zinc-700 transition hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-100">
                            Cachet
                            @auth
                                <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] font-medium text-zinc-600 ring-1 ring-zinc-900/10 dark:bg-zinc-800 dark:text-zinc-400 dark:ring-white/15">{{ $cachetVersion }}</span>
                            @endauth
                        </a>
                    </div>
                @endif

                @if ($showTimezone)
                    <div id="cachet-footer-timezone" data-slot="timezone" data-timezone="{{ $timezone }}" x-data="{
                        zone:
                            $el.dataset.timezone === '-'
                                ? Intl.DateTimeFormat().resolvedOptions().timeZone
                                : $el.dataset.timezone,
                    }">
                        <span x-text="@js(str_replace('*', '', __('cachet::cachet.all_times_shown_in'))).replace(':timezone', zone)"></span>
                        <span x-text="
                            new Date().toLocaleDateString(undefined, {
                                timeZone: zone,
                                day: 'numeric',
                                month: 'short',
                                year: 'numeric',
                            })
                        "></span>
                    </div>
                @endif

                <a href="{{ request()->routeIs('cachet.status-page') ? '#status-header' : route('cachet.status-page') }}" class="inline-flex min-h-10 items-center gap-1 font-medium text-zinc-800 underline-offset-4 hover:underline dark:text-zinc-200">
                    {{ __('cachet::cachet.back_status') }}
                    <x-heroicon-m-arrow-up class="size-3.5" aria-hidden="true" />
                </a>
            </div>
            {{ $footerHook }}
        </div>
    </footer>
@endif
