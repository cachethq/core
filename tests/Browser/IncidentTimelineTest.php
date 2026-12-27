<?php

use Cachet\Settings\AppSettings;

it('shows each timeline day under its own date in timezones behind UTC', function (string $timezone, string $browserTimezone) {
    $settings = app(AppSettings::class);
    $settings->active_incidents_only = false;
    $settings->timezone = $timezone;
    $settings->save();

    visit(route('cachet.status-page', ['from' => '2026-12-20']))
        ->withTimezone($browserTimezone)
        ->assertSeeIn('[data-component="incident-day"][data-date="2026-12-20"] [data-slot="date"]', 'Dec 20, 2026')
        ->assertSeeIn('[data-component="incident-day"][data-date="2026-12-14"] [data-slot="date"]', 'Dec 14, 2026');
})->with([
    'configured timezone' => ['America/New_York', 'UTC'],
    'browser timezone' => ['-', 'America/Los_Angeles'],
]);
