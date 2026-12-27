@props(['schedules', 'inProgress' => false])

<section data-component="{{ $inProgress ? 'maintenance-in-progress' : 'schedules' }}" class="flex flex-col gap-3">
    <h2 data-slot="title" class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ __($inProgress ? 'cachet::schedule.maintenance_in_progress' : 'cachet::schedule.upcoming_maintenance') }}</h2>

    <div data-slot="content" class="status-card group relative">
        <ul data-slot="list" class="divide-y divide-zinc-900/5 dark:divide-white/10">
            @foreach($schedules as $schedule)
                @if ($inProgress)
                    <x-cachet::status-event :event="$schedule" />
                @else
                    <x-cachet::schedule :schedule="$schedule" />
                @endif
            @endforeach
        </ul>
    </div>
</section>
