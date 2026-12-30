<?php

use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ThemeModeEnum;
use Cachet\Models\Component;
use Cachet\Models\Metric;
use Cachet\Settings\AppSettings;
use Cachet\Settings\MailSettings;
use Cachet\Settings\ThemeSettings;

it('summarises only the selected metric period and distinguishes zero from missing data', function () {
    app(AppSettings::class)->fill(['display_graphs' => true])->save();
    $metric = Metric::factory()->create(['display_chart' => true, 'places' => 1]);
    $metric->metricPoints()->forceCreate(['value' => 15, 'created_at' => now()->subHours(3)]);
    $metric->metricPoints()->forceCreate(['value' => 0, 'created_at' => now()->subHours(2)]);
    $metric->metricPoints()->forceCreate(['value' => 60, 'created_at' => now()->subDays(2)]);

    visit(route('cachet.status-page'))
        ->assertSeeIn('[data-slot="latest"]', '0.0')
        ->assertSeeIn('[data-slot="average"]', '7.5')
        ->click('Week')
        ->assertSeeIn('[data-slot="average"]', '25.0')
        ->click('Last hour')
        ->assertSee('No measurements in this period.')
        ->assertMissing('[data-slot="average"]');
});

it('keeps the metric area translucent beneath the line', function () {
    $settings = app(AppSettings::class);
    $settings->display_graphs = true;
    $settings->save();

    $metric = Metric::factory()->create(['display_chart' => true]);
    foreach ([0, 100, 100, 0] as $index => $value) {
        $metric->metricPoints()->forceCreate(['value' => $value, 'created_at' => now()->subHours(4 - $index)]);
    }

    visit(route('cachet.status-page'))->assertScript(<<<'JS'
        (() => {
            const canvas = document.querySelector('[data-cachet-metric] canvas');
            const pixels = canvas.getContext('2d').getImageData(canvas.width / 2, canvas.height / 2, 1, 30).data;
            return pixels.filter((_, i) => i % 4 === 3).every(alpha => alpha > 0 && alpha < 100);
        })()
        JS);
});

it('matches uptime bars to the corresponding component indicators in both themes', function () {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    foreach ([ComponentStatusEnum::operational, ...ComponentStatusEnum::outage(), ComponentStatusEnum::under_maintenance] as $status) {
        Component::factory()->create(['status' => $status, 'created_at' => now()->subDays(2)]);
    }

    $matchingColours = <<<'JS'
        (() => {
            const rows = [...document.querySelectorAll('[data-component="system-status-component"]')];
            const colours = rows.map(row => {
                const icon = row.querySelector('[data-slot="status-icon"] svg');
                const bar = row.querySelector('[data-slot="indicators"] > :nth-last-child(2) button');
                return getComputedStyle(icon).color === getComputedStyle(bar).backgroundColor
                    ? getComputedStyle(icon).color : null;
            });
            return !colours.includes(null) && new Set(colours).size === 5;
        })()
        JS;

    visit(route('cachet.status-page'))
        ->inLightMode()
        ->assertScript($matchingColours)
        ->click('[data-theme-toggle]')
        ->click('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->assertScript($matchingColours);
});

it('fits all header actions on a narrow status page', function () {
    $settings = app(MailSettings::class);
    $settings->allow_subscribers = true;
    $settings->save();

    visit(route('cachet.status-page'))
        ->resize(1200, 800)
        ->assertVisible('header a[href$="/history"]')
        ->assertMissing('main a[href$="/history"]')
        ->resize(320, 700)
        ->assertMissing('header a[href$="/history"]')
        ->assertVisible('main a[href$="/history"]')
        ->assertVisible('[data-slot="subscribe"]')
        ->assertVisible('[data-theme-toggle]')
        ->assertVisible('[data-slot="dashboard"]')
        ->assertScript('document.documentElement.scrollWidth === window.innerWidth');
});

it('shows the theme toggle and follows the system preference by default', function () {
    visit(route('cachet.status-page'))
        ->inLightMode()
        ->assertScript('document.documentElement.dataset.themeMode', 'auto')
        ->assertVisible('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('light')")
        ->assertScript("document.documentElement.classList.contains('dark')", false)
        ->assertNoJavaScriptErrors();
});

it('resolves to dark for visitors whose system prefers dark', function () {
    visit(route('cachet.status-page'))
        ->inDarkMode()
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->assertScript('getComputedStyle(document.documentElement).colorScheme', 'dark');
});

it('lets visitors pick a theme and persists the choice across reloads', function () {
    $settings = app(ThemeSettings::class);
    $settings->accent = 'indigo';
    $settings->accent_pairing = true;
    $settings->save();

    visit(route('cachet.status-page'))
        ->inLightMode()
        ->click('[data-theme-toggle]')
        ->assertAriaAttribute('[data-theme-toggle]', 'label', 'Theme: Light')
        ->click('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->assertScript("getComputedStyle(document.querySelector('.status-header')).backgroundColor === getComputedStyle(document.documentElement).backgroundColor")
        ->assertScript("getComputedStyle(document.querySelector('.status-overview')).backgroundColor !== getComputedStyle(document.documentElement).backgroundColor")
        ->assertScript("localStorage.getItem('cachet.theme')", 'dark')
        ->refresh()
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->assertAriaAttribute('[data-theme-toggle]', 'label', 'Theme: Dark');
});

it('returns to the system preference when visitors pick the system theme', function () {
    visit(route('cachet.status-page'))
        ->inDarkMode()
        ->click('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('light')")
        ->assertScript("getComputedStyle(document.querySelector('.status-header')).backgroundColor", 'rgb(255, 255, 255)')
        ->assertScript("getComputedStyle(document.querySelector('.status-overview')).backgroundColor", 'rgb(255, 255, 255)')
        ->click('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->click('[data-theme-toggle]')
        ->assertAriaAttribute('[data-theme-toggle]', 'label', 'Theme: System')
        ->assertScript("document.documentElement.classList.contains('dark')")
        ->assertScript("localStorage.getItem('cachet.theme')", 'auto');
});

it('falls back to the system preference when the stored theme is invalid', function () {
    $page = visit(route('cachet.status-page'))->inLightMode();

    $page->script("localStorage.setItem('cachet.theme', 'purple')");

    $page->refresh()
        ->assertScript("document.documentElement.classList.contains('light')")
        ->assertAriaAttribute('[data-theme-toggle]', 'label', 'Theme: System');
});

it('forces the theme and hides the theme toggle when a theme mode is forced', function (ThemeModeEnum $mode) {
    $settings = app(ThemeSettings::class);
    $settings->theme_mode = $mode;
    $settings->save();

    $page = visit(route('cachet.status-page'));

    $page = $mode === ThemeModeEnum::dark ? $page->inLightMode() : $page->inDarkMode();

    $page->assertScript('document.documentElement.dataset.themeMode', $mode->value)
        ->assertNotPresent('[data-theme-toggle]')
        ->assertScript("document.documentElement.classList.contains('{$mode->value}')")
        ->assertScript('getComputedStyle(document.documentElement).colorScheme', $mode->value);
})->with([ThemeModeEnum::light, ThemeModeEnum::dark]);
