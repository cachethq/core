@props(['row', 'compactDays'])

<div data-component="system-status-component" data-component-id="{{ $row['model']->getKey() }}" class="px-4 py-3">
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
            <x-cachet::component-status-icon :status="$row['status']" />
            <x-cachet::system-status-component-name :model="$row['model']" />
        </div>
        <x-cachet::system-status-uptime :$row />
    </div>
    <x-cachet::system-status-chart :$row :$compactDays class="mt-2 sm:mt-3" />
</div>
