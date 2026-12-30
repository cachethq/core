<x-cachet::cachet :title="$incident->name" page="incident">
    <x-cachet::header />

    <main data-slot="main" class="container mx-auto flex max-w-5xl flex-col space-y-6 px-4 py-10 sm:px-6 lg:px-8">
        <x-cachet::incident :with-date="false" :date="$incident->timestamp" :incidents="[$incident]" :heading-level="1" :show-affected-components="false" />

        <x-cachet::affected-components :components="$incident->components" />

        <x-cachet::event-navigation />
    </main>

    <x-cachet::footer />
</x-cachet::cachet>
