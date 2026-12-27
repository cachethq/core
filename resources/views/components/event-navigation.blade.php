<nav data-component="page-navigation" class="flex justify-center">
    @php($fromHistory = request()->query('from') === 'history')
    <a href="{{ $fromHistory ? route('cachet.status-page.history', request()->only(['components', 'page'])) : route('cachet.status-page') }}" class="status-page-link">
        <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
        {{ __($fromHistory ? 'cachet::history.back' : 'cachet::cachet.back_status') }}
    </a>
</nav>
