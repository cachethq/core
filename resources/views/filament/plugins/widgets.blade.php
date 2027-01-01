@foreach ($widgets as $widget)
    @if ($widget->ability === null || Gate::allows($widget->ability))
        <x-filament::section :heading="__($widget->label)">
            @include($widget->view)
        </x-filament::section>
    @endif
@endforeach
