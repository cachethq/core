<?php

use Cachet\Models\Component;
use Cachet\Models\Schedule;
use Cachet\Settings\AppSettings;

it('keeps the schedule timestamp tooltip inside the viewport and dismisses it without moving focus', function () {
    Schedule::factory()->published()->inTheFuture()->create();
    $time = '[data-component="schedule"] time';

    visit(route('cachet.status-page'))
        ->resize(390, 844)
        ->hover($time)
        ->assertVisible('[data-slot="tooltip"]')
        ->assertScript("(() => { const r = document.querySelector('[data-slot=tooltip]').getBoundingClientRect(); return r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight })()")
        ->keys('body[class]', 'Escape')
        ->assertMissing('[data-slot="tooltip"]')
        ->keys('[data-component="schedule"] h3 a', 'Tab')
        ->assertVisible($time.':focus')
        ->assertVisible('[data-slot="tooltip"]');
});

it('switches between uptime charts without leaving another day open', function () {
    app(AppSettings::class)->fill(['display_system_status' => true])->save();
    [$first, $second] = Component::factory()->count(2)->create();
    $day = '[data-slot="indicators"] > :last-child';

    visit(route('cachet.status-page'))
        ->hover("[data-component-id='{$first->id}'] $day")
        ->assertVisible('[role="tooltip"] time')
        ->hover('[data-component="system-status"] h2')
        ->assertMissing('[role="tooltip"] time')
        ->click("[data-component-id='{$first->id}'] $day")
        ->assertVisible('[role="tooltip"] time')
        ->hover("[data-component-id='{$second->id}'] [data-slot=indicators] > :first-child")
        ->assertVisible('[role="tooltip"] time[datetime="'.today()->subDays(89)->toDateString().'"]')
        ->assertCount('[role="tooltip"] time', 1)
        ->keys('button:focus', 'Escape')
        ->assertMissing('[role="tooltip"] time')
        ->keys('button:focus', 'ArrowLeft')
        ->assertVisible("[data-component-id='{$first->id}'] [data-slot=indicators] > :nth-last-child(2) button:focus")
        ->assertNoJavaScriptErrors();
});

it('keeps uptime and keyboard navigation in sync with the visible chart window', function () {
    app(AppSettings::class)->fill(['display_system_status' => true])->save();
    Component::factory()->create(['created_at' => now()->subYear()]);

    visit(route('cachet.status-page'))
        ->resize(639, 800)
        ->keys('[data-slot="indicators"] > :last-child button', 'Home')
        ->assertVisible('[role="tooltip"] time[datetime="'.today()->subDays(29)->toDateString().'"]')
        ->resize(640, 800)
        ->keys('button:focus', 'Home')
        ->assertVisible('[role="tooltip"] time[datetime="'.today()->subDays(89)->toDateString().'"]')
        ->assertScript('document.querySelector("[data-component=system-status-component]").innerText.includes("% uptime")');
});
