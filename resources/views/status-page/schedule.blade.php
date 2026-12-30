<x-cachet::cachet :title="$schedule->name" page="schedule">
    <x-cachet::header />

    <main data-slot="main" class="container mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 flex flex-col space-y-6">
        <div class="flex flex-col gap-4">
            <div class="status-card group relative">
                <ul>
                    <x-cachet::schedule :schedule="$schedule" :heading-level="1" />
                </ul>
            </div>

            @if ($schedule->updates->isNotEmpty())
                <section data-slot="updates" class="status-card px-4 py-3" aria-labelledby="schedule-updates-title">
                    <h2 id="schedule-updates-title" class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('cachet::schedule.updates') }}</h2>
                    <x-cachet::schedule-updates :$schedule />
                </section>
            @endif
        </div>

        <x-cachet::affected-components :components="$schedule->components" />

        <x-cachet::event-navigation />
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
