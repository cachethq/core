<x-cachet::cachet page="status">
    <x-cachet::header />

    @php($appSettings = app(\Cachet\Settings\AppSettings::class))
    @php($siteName = $appSettings->name ?: config('cachet.title', 'Cachet'))

    <main data-slot="main" class="status-page container mx-auto flex max-w-5xl flex-col gap-4 px-4 py-5 sm:gap-6 sm:px-6 sm:py-10 lg:px-8">
        @if ($appSettings->display_system_status)
            <x-cachet::status-bar :is-heading="true"
                :active-incidents="$activeIncidents" :maintenance="$maintenanceInProgress" class="status-card" />
        @else
            <section data-component="status-overview" class="status-overview relative">
                @if ($appSettings->show_site_name)
                    <div data-slot="masthead" class="status-overview__masthead">
                        <h1 data-slot="title" class="status-overview__title font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ $siteName }}</h1>
                    </div>
                @endif

                <x-cachet::status-bar :is-heading="! $appSettings->show_site_name" />

                <x-cachet::component-groups />
            </section>
        @endif

        @if ($activeIncidents === null && $maintenanceInProgress->isNotEmpty())
            <x-cachet::schedules :schedules="$maintenanceInProgress" :in-progress="true" />
        @endif

        @if ($appSettings->display_system_status)
            <x-cachet::system-status />
        @endif

        <x-cachet::about :show-site-name="false" />

        @if ($display_graphs)
            <x-cachet::metrics />
        @endif

        @if ($upcomingSchedules->isNotEmpty())
            <x-cachet::schedules :schedules="$upcomingSchedules" />
        @endif

        @if ($activeIncidents === null)
            <x-cachet::incident-timeline />
        @endif
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
