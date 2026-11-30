<section data-component="schedules" class="flex flex-col gap-4">
    <h2 data-slot="title" class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ __('cachet::schedule.planned_maintenance_header') }}</h2>

    <div data-slot="content" class="status-card group relative overflow-hidden">
        <ul data-slot="list" class="divide-y divide-zinc-900/10 dark:divide-white/15">
            @foreach($schedules as $schedule)
                <x-cachet::schedule :schedule="$schedule" />
            @endforeach
        </ul>
    </div>
</section>
