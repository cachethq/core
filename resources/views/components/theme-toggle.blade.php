@if (! $themeMode->isForced())
    <button
        type="button"
        x-data="{ labels: @js([
            'auto' => __('cachet::cachet.theme.label', ['mode' => __('cachet::cachet.theme.auto')]),
            'light' => __('cachet::cachet.theme.label', ['mode' => __('cachet::cachet.theme.light')]),
            'dark' => __('cachet::cachet.theme.label', ['mode' => __('cachet::cachet.theme.dark')]),
        ]) }"
        x-cloak
        data-theme-toggle
        :aria-label="labels[$store.theme.mode]"
        :title="labels[$store.theme.mode]"
        @click="$store.theme.select({ auto: 'light', light: 'dark', dark: 'auto' }[$store.theme.mode])"
        class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current dark:text-zinc-300 dark:hover:bg-white/10"
    >
        <x-heroicon-m-sun x-show="$store.theme.mode === 'light'" class="size-5" aria-hidden="true" />
        <x-heroicon-m-moon x-show="$store.theme.mode === 'dark'" class="size-5" aria-hidden="true" />
        <x-heroicon-m-computer-desktop x-show="$store.theme.mode === 'auto'" class="size-5" aria-hidden="true" />
    </button>
@endif
