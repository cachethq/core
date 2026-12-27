@props([
    'model',
    'emphasized' => false,
])

<div data-slot="component-name" class="flex min-w-0 items-center gap-1.5">
    <h3 class="min-w-0 wrap-anywhere {{ $emphasized ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-sm font-medium text-zinc-800 dark:text-zinc-200' }}">
        @if ($model->formattedLink())
            <a href="{{ $model->formattedLink() }}" target="_blank" rel="nofollow noopener" class="hover:underline focus-visible:underline focus-visible:outline-none">{{ $model->name }}</a>
        @else
            {{ $model->name }}
        @endif
    </h3>

    @if ($model->description)
        <x-cachet::component-description :component="$model" class="size-5" />
    @endif
</div>
