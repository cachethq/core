<x-cachet::cachet page="status">
    <x-cachet::header />

    @php($appSettings = app(\Cachet\Settings\AppSettings::class))
    @php($siteName = $appSettings->name ?: config('cachet.title', 'Cachet'))
    @php($summaryMaintenance = $appSettings->active_incidents_only ? $maintenanceInProgress : null)

    <main data-slot="main" class="status-page container mx-auto flex max-w-5xl flex-col gap-4 px-4 py-5 sm:gap-6 sm:px-6 sm:py-10 lg:px-8">
        @if ($appSettings->display_system_status && ! $appSettings->show_site_name)
            <x-cachet::status-bar :is-heading="true" class="status-card"
                :active-incidents="$activeIncidents" :maintenance="$summaryMaintenance" :show-history="$appSettings->active_incidents_only" />
        @else
            <section data-component="status-overview" class="status-overview relative">
                @if ($appSettings->show_site_name)
                    <div data-slot="masthead" class="status-overview__masthead">
                        <h1 data-slot="title" class="status-overview__title font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">{{ $siteName }}</h1>
                    </div>
                @endif

                <x-cachet::status-bar :is-heading="! $appSettings->show_site_name"
                    :active-incidents="$activeIncidents" :maintenance="$summaryMaintenance" :show-history="$appSettings->active_incidents_only" />

                @unless ($appSettings->display_system_status)
                    <x-cachet::component-groups />
                @endunless
            </section>
        @endif

        @if (! $appSettings->active_incidents_only && $maintenanceInProgress->isNotEmpty())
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

        @unless ($appSettings->active_incidents_only)
            <x-cachet::incident-timeline />
        @endunless
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
