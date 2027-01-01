<x-filament-panels::layout>
    <div class="fi-page">
        <div class="fi-page-header-main-ctn">
            <header class="fi-header">
                <h1 class="fi-header-heading">{{ __($page->label) }}</h1>
            </header>
            <div class="fi-page-main">
                <div class="fi-page-content">
                    @include($page->view)
                    @if ($dashboard)
                        @include('cachet::filament.plugins.widgets', ['widgets' => $dashboard->widgets])
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::layout>
