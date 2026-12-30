<?php

use Cachet\Database\Seeders\DatabaseSeeder;
use Cachet\Enums\ComponentGroupVisibilityEnum;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ComponentStatusSourceEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Enums\ThemeModeEnum;
use Cachet\Facades\CachetView;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\ComponentStatusChange;
use Cachet\Models\Incident;
use Cachet\Models\Metric;
use Cachet\Models\Schedule;
use Cachet\Models\Update;
use Cachet\Settings\AppSettings;
use Cachet\Settings\ThemeSettings;
use Cachet\View\RenderHook;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Workbench\App\User;

it('uses the combined status page on a fresh installation', function () {
    Incident::factory()->create(['name' => 'Open incident']);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSee('status-combined', false)
        ->assertSee('Open incident')
        ->assertDontSee('Recent incidents');
});

it('preserves the timeline and system status preference on upgrade', function (bool $display) {
    $settings = app(AppSettings::class);
    $settings->display_system_status = $display;
    $settings->save();
    DB::table('settings')->where('group', 'app')->where('name', 'active_incidents_only')->delete();

    (require __DIR__.'/../../../database/migrations/2024_01_22_205003_preserve_existing_timeline.php')->up();
    (require __DIR__.'/../../../database/migrations/2026_12_02_000001_add_active_incidents_only_setting.php')->up();

    expect($settings->refresh())->display_system_status->toBe($display)->active_incidents_only->toBeFalse();

    $response = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder(['Recent incidents', 'Incident history', __('cachet::incident.timeline.from_label'), __('cachet::incident.timeline.to_label')]);

    expect(substr_count($response->getContent(), 'href="'.route('cachet.status-page.history').'"'))->toBe(1);
})->with([true, false]);

it('only shows published unresolved incidents on the homepage in active mode', function () {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->active_incidents_only = true;
    $settings->save();

    Incident::factory()->create(['name' => 'Pinned postmortem', 'status' => IncidentStatusEnum::fixed, 'stickied' => true]);
    Incident::factory()->scheduled()->create(['name' => 'Unpublished incident']);
    Incident::factory()->create(['name' => 'Members-only incident', 'visible' => ResourceVisibilityEnum::authenticated]);
    Schedule::factory()->published()->inTheFuture()->create(['name' => 'Upcoming database work']);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertDontSee('Active incidents')
        ->assertSee('Upcoming database work');

    $component = Component::factory()->create(['name' => 'Public search']);
    $privateGroup = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);
    $privateComponent = Component::factory()->for($privateGroup, 'group')->create(['name' => 'Internal search']);
    Incident::factory()->create(['name' => 'Long-running outage', 'occurred_at' => now()->subMonths(3)])
        ->components()->attach([$component->id, $privateComponent->id]);

    $response = $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeInOrder(['Long-running outage', 'Ongoing for', 'Affects Public search', 'Incident history', 'Upcoming database work'])
        ->assertDontSee('Internal search')
        ->assertDontSee('Pinned postmortem')
        ->assertDontSee('Unpublished incident')
        ->assertDontSee('Members-only incident')
        ->assertDontSee('Recent incidents');

    expect(substr_count(Str::after($response->getContent(), '</header>'), 'href="'.route('cachet.status-page.history').'"'))->toBe(1);
});

it('prioritises outages over concurrent maintenance in the combined summary', function () {
    $this->freezeTime();
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->active_incidents_only = true;
    $settings->save();

    $search = Component::factory()->create(['name' => 'Search', 'status' => ComponentStatusEnum::operational]);
    $database = Component::factory()->create(['name' => 'Database', 'status' => ComponentStatusEnum::operational]);
    $maintenance = Schedule::factory()->inProgress()->create(['name' => 'Index rebuild']);
    $maintenance->components()->attach($database, ['component_status' => ComponentStatusEnum::under_maintenance]);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeTextInOrder(['Some systems are under maintenance.', 'Index rebuild', 'Affects Database', 'Incident history']);

    Incident::factory()->create(['name' => 'Slow queries', 'occurred_at' => now()->subMinutes(5)])
        ->components()->attach($database, ['component_status' => ComponentStatusEnum::performance_issues]);
    Incident::factory()->create(['name' => 'Missing results', 'occurred_at' => now()->subMinutes(32)])
        ->components()->attach($search, ['component_status' => ComponentStatusEnum::partial_outage]);
    $maintenance->components()->attach($search, ['component_status' => ComponentStatusEnum::under_maintenance]);
    Component::factory()->create(['status' => ComponentStatusEnum::under_maintenance]);

    // Start a new request scope so the banner sees the newly reported incidents.
    $this->app->forgetScopedInstances();
    $response = $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeTextInOrder(['Some systems are experiencing issues.', 'Search', 'Database', 'Missing results', 'Ongoing for 32 minutes', 'Slow queries', 'Index rebuild', 'Incident history', 'System status'])
        ->assertDontSeeText('Maintenance in progress');

    $chips = Str::betweenFirst($response->getContent(), 'data-slot="affected-services"', '</ul>');
    expect(substr_count($chips, 'Search'))->toBe(1);
});

it('shows active incidents and ongoing maintenance above the component list', function () {
    AppSettings::fake(['display_system_status' => false, 'active_incidents_only' => true]);

    Component::factory()->create(['name' => 'Public API']);
    Incident::factory()->create(['name' => 'Slow queries']);
    Incident::factory()->create(['name' => 'Pinned postmortem', 'status' => IncidentStatusEnum::fixed, 'stickied' => true]);
    Schedule::factory()->inProgress()->create(['name' => 'Index rebuild']);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeTextInOrder(['Slow queries', 'Index rebuild', 'Incident history', 'Public API'])
        ->assertDontSee('Pinned postmortem')
        ->assertDontSee('Recent incidents');
});

it('summarises ongoing incidents outside the timeline window in both layouts', function (bool $charts) {
    AppSettings::fake(['display_system_status' => $charts, 'active_incidents_only' => false, 'incident_days' => 7]);

    Component::factory()->create(['name' => 'Public API']);
    Incident::factory()->create(['name' => 'Long-running outage', 'occurred_at' => now()->subMonths(3)]);
    Incident::factory()->create(['name' => 'Resolved outage', 'status' => IncidentStatusEnum::fixed]);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeTextInOrder(['Long-running outage', 'Ongoing for', 'Public API', 'Recent incidents', 'Resolved outage']);
})->with([true, false]);

it('shows current incident impact alongside the timeline and overall status', function () {
    $settings = app(AppSettings::class);
    $settings->active_incidents_only = false;
    $settings->display_system_status = true;
    $settings->save();

    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational, 'created_at' => now()->subDay()]);
    Incident::factory()->create(['status' => IncidentStatusEnum::investigating, 'occurred_at' => now()->subHour()])
        ->components()->attach($component, ['component_status' => ComponentStatusEnum::partial_outage]);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSeeInOrder(['data-component="status-summary"', 'System status', 'aria-label="Partial outage"', 'Recent incidents'], escape: false);
});

it('counts only visible components in the banner and favicon', function () {
    app(AppSettings::class)->fill(['dynamic_favicon' => true])->save();

    Component::factory()->create(['status' => ComponentStatusEnum::operational]);
    $group = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);
    Component::factory()->for($group, 'group')->create(['status' => ComponentStatusEnum::major_outage]);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertSee('All systems are operational.')
        ->assertDontSee('favicon-major-outage.svg');
});

it('shows only viewable affected components on the timeline and event pages', function (bool $authenticated) {
    AppSettings::fake(['active_incidents_only' => false]);

    if ($authenticated) {
        $this->actingAs(User::factory()->create());
    }

    $staff = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);
    $hidden = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::hidden]);
    $components = [
        Component::factory()->create(['name' => 'Public service'])->id,
        Component::factory()->for($staff, 'group')->create(['name' => 'Staff service'])->id,
        Component::factory()->for($hidden, 'group')->create(['name' => 'Hidden service'])->id,
        Component::factory()->disabled()->create(['name' => 'Disabled service'])->id,
    ];
    $incident = Incident::factory()->create();
    $schedule = Schedule::factory()->published()->inTheFuture()->create();
    $events = [
        $incident,
        Incident::factory()->create(['stickied' => true]),
        $schedule,
        Schedule::factory()->published()->completed()->create(),
    ];

    foreach ($events as $event) {
        $event->components()->attach($components, ['component_status' => ComponentStatusEnum::partial_outage]);
    }

    $urls = [
        route('cachet.status-page'),
        route('cachet.status-page.incident', $incident),
        route('cachet.status-page.schedule', $schedule),
    ];

    foreach ($urls as $url) {
        $response = $this->get($url)->assertOk()->assertSee('Public service')
            ->assertDontSee('Hidden service')->assertDontSee('Disabled service');

        if ($authenticated) {
            $response->assertSee('Staff service');
        } else {
            $response->assertDontSee('Staff service');
        }
    }
})->with([false, true]);

it('includes staff incident impact on the signed-in status page but not the public badge', function (bool $charts) {
    AppSettings::fake(['display_system_status' => $charts, 'dynamic_favicon' => true]);
    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational, 'created_at' => now()->subDay()]);
    Incident::factory()->create(['name' => 'Internal outage', 'visible' => ResourceVisibilityEnum::authenticated, 'occurred_at' => now()->subHour()])
        ->components()->attach($component, ['component_status' => ComponentStatusEnum::major_outage]);

    $this->get(route('cachet.status-page'))->assertOk()->assertDontSee('Internal outage')->assertSee('All systems are operational.');
    $this->app->forgetScopedInstances();
    $this->actingAs(User::factory()->create())->get(route('cachet.status-page'))->assertOk()
        ->assertSee('Internal outage')->assertSee('favicon-major-outage.svg')
        ->assertSeeText('Some systems are experiencing major issues.')
        ->assertSee('Major outage');
    $this->get(route('cachet.status-page.badge'))->assertOk()->assertSee('All systems are operational.');
})->with([true, false]);

it('reports site-wide maintenance on the page and badge only after publication', function (bool $published) {
    $schedule = Schedule::factory()->inProgress();
    ($published ? $schedule->published() : $schedule->scheduled())->create();

    $expected = $published ? 'Some systems are under maintenance.' : 'All systems are operational.';
    $this->get(route('cachet.status-page'))->assertOk()->assertSeeText($expected);
    $this->get(route('cachet.status-page.badge'))->assertOk()->assertSee($expected);
})->with([false, true]);

it('prioritizes outages over maintenance on the page and badge', function () {
    Component::factory()->create(['status' => ComponentStatusEnum::under_maintenance]);
    Component::factory()->create(['status' => ComponentStatusEnum::partial_outage]);

    $this->get(route('cachet.status-page'))->assertOk()->assertSeeText('Some systems are experiencing issues.');
    $this->get(route('cachet.status-page.badge'))->assertOk()->assertSee('Some systems are experiencing issues.');
});

it('renders an SVG badge for the overall status page status', function () {
    Component::factory()->create(['status' => ComponentStatusEnum::operational]);

    $response = $this->get(route('cachet.status-page.badge'))
        ->assertOk()
        ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8')
        ->assertSee('<svg', escape: false)
        ->assertSee('All systems are operational.');

    expect($response->headers->get('cache-control'))
        ->toContain('public')
        ->toContain('max-age=60')
        ->toContain('s-maxage=60');
});

it('renders an SVG badge for a public component', function () {
    $component = Component::factory()->create([
        'name' => 'Public API',
        'status' => ComponentStatusEnum::major_outage,
    ]);

    $this->get(route('cachet.status-page.component.badge', $component))
        ->assertOk()
        ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8')
        ->assertSee('<svg', escape: false)
        ->assertSee('Public API')
        ->assertSee('Major outage');
});

it('does not render a badge for a component in a private group', function () {
    $group = ComponentGroup::factory()->create(['visible' => 0]);
    $component = Component::factory()->create(['component_group_id' => $group->id]);

    $this->get(route('cachet.status-page.component.badge', $component))
        ->assertNotFound();
});

it('does not render a badge for a disabled component', function () {
    $component = Component::factory()->create(['enabled' => false]);

    $this->get(route('cachet.status-page.component.badge', $component))
        ->assertNotFound();
});

it('can hide the site name and about content without changing status page metadata', function () {
    $settings = app(AppSettings::class);
    $settings->name = 'Acme Status';
    $settings->about = 'A private production system.';
    $settings->show_site_name = false;
    $settings->show_about = false;
    $settings->save();

    $response = $this->get(route('cachet.status-page'))->assertOk();
    $body = Str::after($response->getContent(), '<body');

    expect($body)
        ->not->toContain('Acme Status')
        ->not->toContain('A private production system.');

    $response
        ->assertSee('<title>Acme Status</title>', escape: false)
        ->assertSee('<meta name="description" content="A private production system." />', escape: false);
});

it('shows the site name once when it is enabled', function (bool $charts) {
    $settings = app(AppSettings::class);
    $settings->display_system_status = $charts;
    $settings->name = 'Acme Status';
    $settings->show_site_name = true;
    $settings->show_about = false;
    $settings->save();

    $response = $this->get(route('cachet.status-page'))->assertOk();
    $body = Str::after($response->getContent(), '<body');

    expect(substr_count($body, 'Acme Status'))->toBe(1);
})->with([true, false]);

it('uses a logical heading hierarchy for components', function () {
    AppSettings::fake(['display_system_status' => false]);

    $group = ComponentGroup::factory()->create(['name' => 'Core services']);
    Component::factory()->create(['name' => 'Public API']);
    Component::factory()->create(['name' => 'Core API', 'component_group_id' => $group->id]);

    $page = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->getContent();

    expect($page)
        ->toMatch('/<h2[^>]*>\s*Core services\s*<\\/h2>/')
        ->toMatch('/<h3[^>]*>\s*Core API\s*<\\/h3>/')
        ->toMatch('/<h2[^>]*>\s*Public API\s*<\\/h2>/');
});

it('renders the components after hook after each component', function () {
    AppSettings::fake(['display_system_status' => false]);

    Component::factory()->create(['name' => 'Public API']);
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_COMPONENTS_AFTER, fn () => '<span>components-after-hook</span>');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('components-after-hook');
});

it('renders the declared banner metrics and footer hooks', function () {
    Metric::factory()->create([
        'visible' => ResourceVisibilityEnum::guest,
        'display_chart' => true,
        'show_when_empty' => true,
    ]);
    Cache::forget('cachet::metrics.guests');

    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_BANNER, fn () => '<span>banner-hook</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_METRICS_BEFORE, fn () => '<span>metrics-before-hook</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_METRICS_AFTER, fn () => '<span>metrics-after-hook</span>');
    CachetView::registerRenderHook(RenderHook::FOOTER, fn () => '<span>footer-hook</span>');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder([
            'data-component="header"',
            'banner-hook',
            'metrics-before-hook',
            'data-component="metrics"',
            'metrics-after-hook',
            'data-component="footer"',
            'footer-hook',
        ], escape: false);
});

it('renders a footer hook without built-in footer content', function () {
    $settings = app(AppSettings::class);
    $settings->show_support = false;
    $settings->show_timezone = false;
    $settings->save();

    CachetView::registerRenderHook(RenderHook::FOOTER, fn () => '<span>footer-hook</span>');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('data-component="footer"', escape: false)
        ->assertSee('footer-hook');
});

it('renders status summary and incident timeline hooks', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_STATUS_SUMMARY_BEFORE, fn () => '<span>summary-before-hook</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_STATUS_SUMMARY_AFTER, fn () => '<span>summary-after-hook</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_INCIDENT_TIMELINE_BEFORE, fn () => '<span>timeline-before-hook</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_INCIDENT_TIMELINE_AFTER, fn () => '<span>timeline-after-hook</span>');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder([
            'summary-before-hook',
            'data-component="status-summary"',
            'summary-after-hook',
            'timeline-before-hook',
            'data-component="incident-timeline"',
            'timeline-after-hook',
        ], escape: false);
});

it('calculates uptime for the 30-day and 90-day charts separately', function () {
    Carbon::setTestNow('2026-09-30 12:00:00');

    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $group = ComponentGroup::factory()->create(['name' => 'APIs']);
    $component = Component::factory()->create([
        'name' => 'Responses',
        'description' => 'Response **API** status.',
        'link' => 'https://status.example.com/responses',
        'component_group_id' => $group->id,
        'status' => ComponentStatusEnum::operational,
        'created_at' => now()->subYear(),
    ]);
    ComponentStatusChange::unguarded(fn () => $component->statusChanges()->create([
        'old_status' => ComponentStatusEnum::operational,
        'new_status' => ComponentStatusEnum::major_outage,
        'source' => ComponentStatusSourceEnum::Manual,
        'created_at' => now()->subDays(10),
        'updated_at' => now()->subDays(10),
    ]));
    ComponentStatusChange::unguarded(fn () => $component->statusChanges()->create([
        'old_status' => ComponentStatusEnum::major_outage,
        'new_status' => ComponentStatusEnum::operational,
        'source' => ComponentStatusSourceEnum::Manual,
        'created_at' => now()->subDays(10)->addMinutes(10),
        'updated_at' => now()->subDays(10)->addMinutes(10),
    ]));

    // Only the last ten minutes of this window belong to the compact chart.
    Schedule::factory()->create([
        'scheduled_at' => '2026-08-31 23:00:00',
        'completed_at' => '2026-09-01 00:10:00',
    ])->components()->attach($component, ['component_status' => ComponentStatusEnum::under_maintenance]);

    $page = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder(['data-status="operational"', 'data-component="system-status"'], escape: false)
        ->assertSee('APIs')
        ->assertSee('Responses')
        ->assertSee('href="https://status.example.com/responses"', escape: false)
        ->assertSee('Response <strong>API</strong> status.', escape: false)
        ->assertSee('data-slot="status-icon"', escape: false)
        ->assertSee('aria-label="Operational"', escape: false)
        ->assertSee('99.94% uptime')
        ->assertSee('99.95% uptime')
        ->assertSee('Sep 1')
        ->assertSee('Jul 3')
        ->assertSee('Sep 30, 2026')
        ->assertSee('Status changed to Major outage.')
        ->assertSee('No incidents or maintenance reported.')
        ->getContent();

    expect(substr_count($page, 'data-component="system-status-day"'))->toBe(180)
        ->and($page)->toContain('Sep 20, 2026: Major outage');
});

it('keeps uptime unchanged when a resolved incident is edited', function (int $daysAgo, string $expected) {
    $today = Carbon::parse('2026-09-30 12:00:00');
    $this->travelTo($today);
    app(AppSettings::class)->fill(['display_system_status' => true])->save();
    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational, 'created_at' => now()->subDays(10)]);
    $this->travelTo($today->copy()->subDays($daysAgo));
    $incident = Incident::factory()->create(['occurred_at' => now()]);
    $incident->components()->attach($component, ['component_status' => ComponentStatusEnum::major_outage]);
    $this->travelTo(now()->addDay());
    $incident->update(['status' => IncidentStatusEnum::fixed]);

    $this->travelTo($today);
    $incident->update(['private_note' => 'Reviewed runbook']);

    $this->get(route('cachet.status-page'))->assertOk()->assertSee($expected);
})->with(['outside chart' => [180, '100.00% uptime'], 'inside chart' => [5, '90.00% uptime']]);

it('counts only affected intervals when a fixed incident reopens', function () {
    $this->travelTo(Carbon::parse('2026-09-30 12:00:00'));
    $component = Component::factory()->create(['status' => ComponentStatusEnum::operational, 'created_at' => now()->subDays(10)]);
    $incident = Incident::factory()->create(['occurred_at' => now()->subDays(5), 'status' => IncidentStatusEnum::investigating]);
    $incident->components()->attach($component, ['component_status' => ComponentStatusEnum::major_outage]);
    $incident->updates()->forceCreate(['status' => IncidentStatusEnum::fixed, 'created_at' => now()->subDays(4), 'message' => 'Resolved']);
    $incident->updates()->forceCreate(['status' => null, 'created_at' => now()->subDays(3), 'message' => 'Postmortem']);
    $incident->updates()->forceCreate(['status' => IncidentStatusEnum::investigating, 'created_at' => now()->subDays(2), 'message' => 'Reopened']);

    $this->blade('<x-cachet::system-status />')
        ->assertSee('aria-label="Major outage"', escape: false)
        ->assertSee('70.00% uptime')
        ->assertSeeInOrder(['Sep 25, 2026: Major outage', 'Sep 27, 2026: Operational', 'Sep 30, 2026: Major outage']);
});

it('shows the demo login between the status summary and services', function (bool $showUptime, string $services) {
    config(['cachet.demo_mode' => true, 'cachet.dashboard_path' => 'admin']);
    $settings = app(AppSettings::class);
    $settings->about = 'Old description';
    $settings->show_about = false;
    $settings->save();

    $this->seed(DatabaseSeeder::class);
    expect($settings->refresh()->about)->toBeNull();

    $settings->about = 'Service notices';
    $settings->display_system_status = $showUptime;
    $settings->save();

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder(['data-component="status-summary"', 'Try Cachet', 'data-component="'.$services.'"', 'Service notices'], escape: false)
        ->assertSeeText('test@test.com')
        ->assertSeeText('test123')
        ->assertSee('href="/admin"', escape: false);
})->with([
    'uptime chart' => [true, 'system-status'],
    'compact list' => [false, 'component-list'],
]);

it('shows a full 90 days of uptime with recovered outages after a demo reset', function () {
    $this->travelTo(Carbon::parse('2026-11-30 12:00:00'));
    config(['cachet.uploads.disk' => 'demo']);
    $disk = Storage::fake('demo');
    $this->seed(DatabaseSeeder::class);
    expect($disk->get('demo/branding/acme-demo.svg'))->toContain('Cachet Demo');
    $this->seed(DatabaseSeeder::class);

    $page = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('ACME Status')
        ->assertSee($disk->url('demo/branding/acme-demo.svg'))
        ->assertSee('Delayed project exports')
        ->assertDontSee('data-component="about"', escape: false)
        ->assertDontSee('test@test.com')
        ->assertDontSee('test123')
        ->assertSee('data-component="system-status"', escape: false)
        ->assertDontSee('No data')
        ->assertDontSee('100.00% uptime')
        ->getContent();

    expect(substr_count($page, 'aria-label="Sep 2, 2026: Operational"'))->toBe(5) // Four components and their group summary.
        ->and(substr_count($page, 'Status changed to Operational.'))->toBeGreaterThanOrEqual(12)
        ->and(substr_count($page, 'aria-label="Nov 30, 2026: Operational"'))->toBe(3); // Only the dashboard is affected today.
});

it('includes incident and maintenance events with their standard icons', function () {
    Carbon::setTestNow('2026-09-30 12:00:00');

    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $component = Component::factory()->create([
        'name' => 'API',
        'status' => ComponentStatusEnum::operational,
        'created_at' => now()->subYear(),
    ]);
    $incident = Incident::factory()->create([
        'name' => 'API unavailable',
        'status' => IncidentStatusEnum::fixed,
        'occurred_at' => now()->subDays(10),
        'created_at' => now()->subDays(10),
        'updated_at' => now()->subDays(10)->addMinutes(10),
    ]);
    $incident->components()->attach($component, [
        'component_status' => ComponentStatusEnum::major_outage,
    ]);
    $schedule = Schedule::factory()->published()->create([
        'name' => 'Database Server Upgrade',
        'scheduled_at' => now()->subDays(10)->addMinutes(2),
        'completed_at' => now()->subDays(10)->addMinutes(8),
    ]);
    $schedule->components()->attach($component, [
        'component_status' => ComponentStatusEnum::under_maintenance,
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('99.99% uptime')
        ->assertSee('Sep 20, 2026: Major outage')
        ->assertSee('API unavailable')
        ->assertSee('Database Server Upgrade')
        ->assertSee('data-event-icon="cachet-incident"', escape: false)
        ->assertSee('data-event-icon="cachet-maintenance"', escape: false);
});

it('renders pre-creation days as no data', function () {
    Carbon::setTestNow('2026-09-30 12:00:00');

    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    Component::factory()->create([
        'name' => 'New API',
        'status' => ComponentStatusEnum::operational,
        'created_at' => now()->subDay(),
    ]);

    $page = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('New API')
        ->assertSee('100.00% uptime')
        ->getContent();

    expect($page)->toContain('Jul 3, 2026: No data');
});

it('renders hooks around system status groups and components', function () {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $group = ComponentGroup::factory()->create();
    Component::factory()->create(['component_group_id' => $group->id]);

    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_SYSTEM_STATUS_BEFORE, fn () => '<span>system-before</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_SYSTEM_STATUS_GROUP_BEFORE, fn () => '<span>group-before</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_SYSTEM_STATUS_COMPONENT_AFTER, fn () => '<span>component-after</span>');
    CachetView::registerRenderHook(RenderHook::STATUS_PAGE_SYSTEM_STATUS_AFTER, fn () => '<span>system-after</span>');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder([
            'system-before',
            'data-component="system-status"',
            'group-before',
            'data-component="system-status-group"',
            'data-component="system-status-component"',
            'component-after',
            'system-after',
        ], escape: false);
});

it('opens system status groups by default according to their collapsed setting', function () {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $expanded = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::expanded]);
    $collapsed = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::collapsed]);
    $collapsedWithIncident = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::collapsed]);
    Component::factory()->create(['component_group_id' => $expanded->id]);
    Component::factory()->create(['component_group_id' => $collapsed->id]);
    Incident::factory()->create()->components()->attach(
        Component::factory()->create(['component_group_id' => $collapsedWithIncident->id]),
        ['component_status' => ComponentStatusEnum::major_outage],
    );

    $page = $this->get(route('cachet.status-page'))->assertOk()->getContent();

    expect($page)
        ->toMatch(systemStatusGroupPattern($expanded, open: true))
        ->toMatch(systemStatusGroupPattern($collapsed, open: false))
        ->toMatch(systemStatusGroupPattern($collapsedWithIncident, open: false));
});

it('opens a collapsed unless incident system status group only for an unresolved incident on a displayed component', function (Closure $setup, bool $open) {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $group = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::collapsed_unless_incident]);
    Component::factory()->create(['component_group_id' => $group->id]);
    $setup($group);

    $page = $this->get(route('cachet.status-page'))->assertOk()->getContent();

    expect($page)->toMatch(systemStatusGroupPattern($group, $open));
})->with([
    'no incident' => [fn (ComponentGroup $group) => null, false],
    'unresolved incident' => [fn (ComponentGroup $group) => Incident::factory()->create()->components()->attach(
        $group->components()->first(),
        ['component_status' => ComponentStatusEnum::major_outage],
    ), true],
    'resolved incident' => [fn (ComponentGroup $group) => Incident::factory()->create(['status' => IncidentStatusEnum::fixed])->components()->attach(
        $group->components()->first(),
        ['component_status' => ComponentStatusEnum::major_outage],
    ), false],
    'unresolved incident on a disabled component' => [fn (ComponentGroup $group) => Incident::factory()->create()->components()->attach(
        Component::factory()->disabled()->create(['component_group_id' => $group->id]),
        ['component_status' => ComponentStatusEnum::major_outage],
    ), false],
    'unpublished incident' => [fn (ComponentGroup $group) => Incident::factory()->scheduled()->create()->components()->attach(
        $group->components()->first(),
        ['component_status' => ComponentStatusEnum::major_outage],
    ), false],
]);

it('opens a collapsed unless incident system status group for an authenticated-only incident only when signed in', function (bool $authenticated) {
    $this->travelTo(Carbon::parse('2026-09-20 12:00:00'));
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->save();

    $group = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::collapsed_unless_incident]);
    Incident::factory()->create(['visible' => ResourceVisibilityEnum::authenticated, 'occurred_at' => now()->subHour()])->components()->attach(
        Component::factory()->create(['component_group_id' => $group->id, 'status' => ComponentStatusEnum::operational, 'created_at' => now()->subDay()]),
        ['component_status' => ComponentStatusEnum::major_outage],
    );

    if ($authenticated) {
        $this->actingAs(User::factory()->create());
    }

    $page = $this->get(route('cachet.status-page'))->assertOk()->getContent();

    expect($page)->toMatch(systemStatusGroupPattern($group, open: $authenticated))
        ->toContain($authenticated ? 'Sep 20, 2026: Major outage' : 'Sep 20, 2026: Operational');
})->with([
    'guest' => [false],
    'signed in' => [true],
]);

it('shows the worst component status of a system status group', function (bool $showGroupStatus) {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->show_component_group_status = $showGroupStatus;
    $settings->save();

    $group = ComponentGroup::factory()->create(['name' => 'Core services']);
    Component::factory()->create(['component_group_id' => $group->id, 'status' => ComponentStatusEnum::major_outage]);
    Component::factory()->create(['component_group_id' => $group->id]);

    $page = $this->get(route('cachet.status-page'))->assertOk()->getContent();
    $header = str($page)->after('data-component-group-id="'.$group->id.'"')->before('Core services')->toString();

    expect($header)->not->toContain('text-emerald-500');
    if ($showGroupStatus) {
        expect($header)->toContain('aria-label="Major outage"');
    } else {
        expect($header)->not->toContain('data-slot="status-icon"');
    }
})->with([
    'group status shown' => [true],
    'group status hidden' => [false],
]);

it('summarizes the statuses shown in the system status group', function (ComponentStatusEnum $status, Closure $setup, ComponentStatusEnum $expected) {
    $settings = app(AppSettings::class);
    $settings->display_system_status = true;
    $settings->show_component_group_status = true;
    $settings->save();

    $group = ComponentGroup::factory()->create(['collapsed' => ComponentGroupVisibilityEnum::collapsed]);
    $component = Component::factory()->create(['component_group_id' => $group->id, 'status' => $status]);
    $setup($component);

    $page = str($this->get(route('cachet.status-page'))->assertOk()->getContent());
    $header = $page->after('data-component-group-id="'.$group->id.'"')->before('</button>');
    $row = $page->after('data-component-id="'.$component->id.'"')->before('</div>');
    $icon = 'data-slot="status-icon" aria-label="'.$expected->getLabel().'"';

    expect($row->toString())->toContain($icon)
        ->and($header->toString())->toContain($icon);
})->with([
    'disabled component in major outage' => [ComponentStatusEnum::operational, fn (Component $component) => Component::factory()->disabled()->create([
        'component_group_id' => $component->component_group_id,
        'status' => ComponentStatusEnum::major_outage,
    ]), ComponentStatusEnum::operational],
    'major outage during maintenance' => [ComponentStatusEnum::major_outage, fn (Component $component) => Schedule::factory()->published()->inProgress()->create()->components()->attach(
        $component,
        ['component_status' => ComponentStatusEnum::under_maintenance],
    ), ComponentStatusEnum::under_maintenance],
]);

function systemStatusGroupPattern(ComponentGroup $group, bool $open): string
{
    $tag = '<div data-component="system-status-group" data-component-group-id="'.$group->id.'" x-data x-disclosure';

    return '/'.preg_quote($tag, '/').($open ? '\s+default-open\s*>' : '\s*>').'/';
}

it('renders stable theme attributes on the status page', function () {
    $settings = app(AppSettings::class);
    $settings->display_system_status = false;
    $settings->active_incidents_only = false;
    $settings->about = 'Service status and uptime.';
    $settings->show_about = true;
    $settings->save();

    $group = ComponentGroup::factory()->create();
    $component = Component::factory()->create(['component_group_id' => $group->id]);
    $metric = Metric::factory()->create([
        'visible' => ResourceVisibilityEnum::guest,
        'display_chart' => true,
        'show_when_empty' => true,
    ]);
    $schedule = Schedule::factory()->inTheFuture()->create();
    $incident = Incident::factory()->create();
    Cache::forget('cachet::metrics.guests');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('data-page="status"', escape: false)
        ->assertSee('data-component="header"', escape: false)
        ->assertSee('data-component="status-overview"', escape: false)
        ->assertSee('data-component="status-summary"', escape: false)
        ->assertSee('data-component="component-list"', escape: false)
        ->assertSee('data-component="component-group"', escape: false)
        ->assertSee('data-component="component"', escape: false)
        ->assertSee('data-component="about"', escape: false)
        ->assertSee('data-component="metrics"', escape: false)
        ->assertSee('data-component="metric"', escape: false)
        ->assertSee('data-component="schedules"', escape: false)
        ->assertSee('data-component="schedule"', escape: false)
        ->assertSee('data-component="incident-timeline"', escape: false)
        ->assertSee('data-component="incident-day"', escape: false)
        ->assertSee('data-component="incident"', escape: false)
        ->assertSee('data-component="incident-update"', escape: false)
        ->assertSee('data-component="incident-update-status"', escape: false)
        ->assertSee('data-component="badge"', escape: false)
        ->assertSee('data-component="timestamp"', escape: false)
        ->assertSee('data-component="logo"', escape: false)
        ->assertSee('data-component="footer"', escape: false)
        ->assertSee('data-component-group-id="'.$group->getKey().'"', escape: false)
        ->assertSee('data-component-id="'.$component->getKey().'"', escape: false)
        ->assertSee('data-metric-id="'.$metric->getKey().'"', escape: false)
        ->assertSee('data-schedule-id="'.$schedule->getKey().'"', escape: false)
        ->assertSee('data-incident-id="'.$incident->getKey().'"', escape: false)
        ->assertSee('data-update-id="reported"', escape: false)
        ->assertSee('data-slot="main"', escape: false)
        ->assertSee('data-slot="title"', escape: false)
        ->assertSee('data-slot="status"', escape: false)
        ->assertSee('data-slot="indicator"', escape: false)
        ->assertSee('data-slot="content"', escape: false);
});

it('gives status page controls accessible names', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    Component::factory()->create([
        'name' => 'Public API',
        'description' => 'The public API.',
    ]);

    $page = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('aria-label="'.__('cachet::component.description_label', ['component' => 'Public API']).'"', escape: false)
        ->assertSee('aria-label="'.__('cachet::incident.timeline.date_range_label').'"', escape: false)
        ->getContent();

    expect($page)
        ->toMatch('/<label[^>]*>.*'.__('cachet::incident.timeline.from_label').'.*<input[^>]*type="date"/s')
        ->toMatch('/<label[^>]*>.*'.__('cachet::incident.timeline.to_label').'.*<input[^>]*type="date"/s');
});

it('marks the page for conditional metrics loading only when a metric chart exists', function () {
    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertDontSee('data-cachet-metric', escape: false);

    Metric::factory()->create([
        'visible' => ResourceVisibilityEnum::guest,
        'display_chart' => true,
        'show_when_empty' => true,
    ]);
    Cache::forget('cachet::metrics.guests');

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('data-cachet-metric', escape: false)
        ->assertSee('x-on:keydown.arrow-right.prevent', escape: false)
        ->assertSee('x-on:keydown.arrow-left.prevent', escape: false)
        ->assertSee('x-on:keydown.home.prevent', escape: false)
        ->assertSee('x-on:keydown.end.prevent', escape: false);
});

it('shows the configured component group summary', function (bool $showStatus, int $count, string $summary) {
    AppSettings::fake(['display_system_status' => false, 'show_component_group_status' => $showStatus]);

    $group = ComponentGroup::factory()->create(['name' => 'Core services']);
    $firstComponent = Component::factory()->create([
        'component_group_id' => $group->id,
        'status' => ComponentStatusEnum::major_outage,
    ]);
    $secondComponent = Component::factory()->create(['component_group_id' => $group->id]);
    $incidents = Incident::factory()->count($count)->create(['status' => IncidentStatusEnum::investigating]);
    foreach ($incidents as $incident) {
        $incident->components()->attach([$firstComponent->id, $secondComponent->id]);
    }

    $page = str($this->get(route('cachet.status-page'))->assertOk()->getContent());
    $header = $page->after('data-component-group-id="'.$group->id.'"')->before('</button>');

    expect($header->after('data-slot="status"')->after('>')->stripTags()->squish()->toString())->toBe($summary);
    if (! $showStatus) {
        expect($header->toString())->toContain('text-zinc-600 dark:text-zinc-300');
    }
})->with([
    'status only' => [true, 0, 'Major outage'],
    'one shared incident' => [true, 1, 'Major outage · 1 Incident'],
    'multiple incidents' => [true, 2, 'Major outage · 2 Incidents'],
    'hidden status without incidents' => [false, 0, '0 Incidents'],
    'hidden status with an incident' => [false, 1, '1 Incident'],
]);

it('can display component tags', function () {
    $component = Component::factory()->create(['description' => null]);
    $component->syncTags(['API']);

    $settings = app(AppSettings::class);
    $settings->display_system_status = false;
    $settings->show_component_tags = true;
    $settings->save();

    $this->get(route('cachet.status-page'))->assertSee('API');
});

it('renders the status page in the configured locale', function () {
    $settings = app(AppSettings::class);
    $settings->locale = 'de';
    $settings->save();

    $this->get(route('cachet.status-page'))->assertOk();

    expect(app()->getLocale())->toBe('de');
});

it('uses a neutral timeline heading for ongoing incidents in an earlier period', function () {
    AppSettings::fake(['locale' => 'de', 'active_incidents_only' => false, 'recent_incidents_only' => false]);
    Incident::factory()->create([
        'name' => 'API-Ausfall',
        'status' => IncidentStatusEnum::identified,
        'occurred_at' => now()->subDays(9),
    ]);

    $this->get(route('cachet.status-page', ['from' => now()->subDays(9)->toDateString()]))
        ->assertSeeTextInOrder(['API-Ausfall', 'Zeitlicher Verlauf der Vorfälle', 'API-Ausfall'])
        ->assertDontSeeText('Vergangene Vorfälle');
});

it('translates the affected components label of incidents', function () {
    AppSettings::fake(['locale' => 'de', 'active_incidents_only' => false]);

    $api = Component::factory()->create(['name' => 'API']);
    $website = Component::factory()->create(['name' => 'Website']);
    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::investigating, 'occurred_at' => now()->subMinutes(15)]);
    $incident->components()->attach([$api->id, $website->id], [
        'component_status' => ComponentStatusEnum::major_outage,
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeTextInOrder([
            'Seit 15 Minuten',
            'Betroffene Komponenten: API und Website',
            'Betroffene Komponenten: API und Website',
        ]);

    $this->get(route('cachet.status-page.history'))
        ->assertOk()
        ->assertSeeText('Betroffene Komponenten: API und Website');
});

it('translates the reported label of incidents with updates', function () {
    AppSettings::fake(['locale' => 'de']);

    $incident = Incident::factory()->create(['status' => IncidentStatusEnum::investigating]);
    $incident->updates()->create([
        'message' => 'We have identified the issue.',
        'status' => IncidentStatusEnum::identified,
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee('Gemeldet')
        ->assertDontSee('Reported');
});

it('does not error when the from query parameter is malformed', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    $this->get(route('cachet.status-page', ['from' => '2024-04-15/']))
        ->assertOk();
});

it('does not error when the from query parameter is not a date', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    $this->get(route('cachet.status-page', ['from' => 'not-a-date']))
        ->assertOk();
});

it('shows in-progress maintenance ahead of upcoming maintenance', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    $upcoming = Schedule::factory()->inTheFuture()->create(['name' => 'Upcoming work on the database']);
    $upcoming->updates()->save(Update::factory()->make(['message' => 'Start moved by one hour.']));
    $maintenance = Schedule::factory()->inProgress()->create(['name' => 'Cache upgrades now underway', 'completed_at' => now()->addHour(), 'message' => 'Original maintenance notice']);
    $maintenance->updates()->save(Update::factory()->make(['message' => 'Old maintenance update', 'created_at' => now()->subHour()]));
    $maintenance->updates()->save(Update::factory()->make(['message' => 'Maintenance progress update', 'created_at' => now()->subMinute()]));
    $publicComponent = Component::factory()->create(['name' => 'Public cache']);
    $privateGroup = ComponentGroup::factory()->create(['visible' => ResourceVisibilityEnum::authenticated]);
    $privateComponent = Component::factory()->for($privateGroup, 'group')->create(['name' => 'Internal cache']);
    $maintenance->components()->attach([$publicComponent->id, $privateComponent->id], ['component_status' => ComponentStatusEnum::under_maintenance]);

    $this->get(route('cachet.status-page'))->assertOk()
        ->assertViewHas('schedules', fn ($schedules) => $schedules->modelKeys() === [$maintenance->id, $upcoming->id])
        ->assertSeeInOrder(['Maintenance in progress', 'Cache upgrades now underway', 'Started:', 'Expected end:', 'Maintenance progress update', 'Affected components', 'Public cache', 'Upcoming maintenance', 'Upcoming work on the database'])
        ->assertSee(route('cachet.status-page.schedule', $maintenance))
        ->assertSee('Start moved by one hour.')
        ->assertDontSee('Original maintenance notice')
        ->assertDontSee('Old maintenance update')
        ->assertDontSee('Internal cache');
});

it('shows completed maintenance in the timeline instead of the maintenance block', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    $completed = Schedule::factory()->completed()->create(['name' => 'Completed maintenance']);

    $response = $this->get(route('cachet.status-page'))->assertOk();

    expect($response->viewData('schedules')->pluck('id'))->not->toContain($completed->id);

    $response->assertSee('Completed maintenance');
});

it('shows stickied incidents at the top of the timeline', function () {
    AppSettings::fake(['active_incidents_only' => false]);

    Incident::factory()->create([
        'name' => 'Pinned incident',
        'stickied' => true,
        'occurred_at' => now()->subMonths(2),
    ]);
    Incident::factory()->create([
        'name' => 'Recent incident',
        'occurred_at' => now(),
    ]);

    $response = $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSeeInOrder(['Recent incidents', 'Pinned incident', 'Recent incident']);

    expect(substr_count(Str::after($response->getContent(), 'data-component="incident-timeline"'), 'Pinned incident'))->toBe(1);
});

it('does not render a dynamic favicon when the setting is disabled', function () {
    Component::factory()->create(['status' => ComponentStatusEnum::major_outage]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertDontSee('favicon-major-outage.svg');
});

it('renders the favicon for the current system status when dynamic favicons are enabled', function (array $componentStatuses, string $favicon) {
    $settings = app(AppSettings::class);
    $settings->dynamic_favicon = true;
    $settings->save();

    foreach ($componentStatuses as $componentStatus) {
        Component::factory()->create(['status' => $componentStatus]);
    }

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee($favicon);
})->with([
    'partial outage' => [[ComponentStatusEnum::operational, ComponentStatusEnum::partial_outage], 'favicon-partial-outage.svg'],
    'major outage' => [[ComponentStatusEnum::major_outage], 'favicon-major-outage.svg'],
    'under maintenance' => [[ComponentStatusEnum::under_maintenance], 'favicon-under-maintenance.svg'],
]);

it('falls back to the default favicon when operational and dynamic favicons are enabled', function () {
    $settings = app(AppSettings::class);
    $settings->dynamic_favicon = true;
    $settings->save();

    Component::factory()->create(['status' => ComponentStatusEnum::operational]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('favicon.ico')
        ->assertDontSee('image/svg+xml');
});

it('does not link a component to a javascript url', function () {
    Component::factory()->create([
        'name' => 'Scriptable API',
        'link' => 'javascript:alert(1)',
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('Scriptable API')
        ->assertDontSee('javascript:alert(1)', escape: false);
});

it('links a component to an http url', function () {
    Component::factory()->create([
        'name' => 'Linked API',
        'link' => 'https://status.example.com/api',
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('href="https://status.example.com/api"', escape: false);
});

it('lets visitors pick a theme when the theme mode is automatic', function () {
    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('data-theme-mode="auto"', escape: false)
        ->assertSee('data-theme-toggle', escape: false);
});

it('forces the theme and hides the theme toggle when a theme mode is forced', function (ThemeModeEnum $mode) {
    $settings = app(ThemeSettings::class);
    $settings->theme_mode = $mode;
    $settings->save();

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('data-theme-mode="'.$mode->value.'"', escape: false)
        ->assertSee('class="bg-accent-background text-zinc-700 dark:text-zinc-300 '.$mode->value.'"', escape: false)
        ->assertDontSee('data-theme-toggle', escape: false);
})->with([ThemeModeEnum::light, ThemeModeEnum::dark]);

it('does not render raw html in component descriptions', function () {
    Component::factory()->create([
        'description' => 'The **primary** API <script>alert(1)</script>',
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee('<strong>primary</strong>', escape: false)
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

it('renders timestamps with the configured display timezone and timezone name', function () {
    $occurredAt = now()->subDay()->startOfMinute();

    $incident = Incident::factory()->create([
        'name' => 'Timezone incident',
        'occurred_at' => $occurredAt,
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee("timeZone: 'UTC'", escape: false)
        ->assertSee("timeZoneName: 'short'", escape: false)
        ->assertSee('datetime="'.$occurredAt->toW3cString().'"', escape: false);
});

it('omits the explicit timezone when the browser default sentinel is set', function () {
    $settings = app(AppSettings::class);
    $settings->timezone = '-';
    $settings->save();

    $incident = Incident::factory()->create([
        'name' => 'Timezone incident',
        'occurred_at' => now()->subDay()->startOfMinute(),
    ]);

    $this->get(route('cachet.status-page.incident', $incident))
        ->assertOk()
        ->assertSee("timeZoneName: 'short'", escape: false)
        ->assertDontSee("timeZone: '", escape: false);
});

it('shows the UTC instant in the timestamp tooltip', function () {
    $occurredAt = now()->subDay()->startOfMinute();

    Incident::factory()->create([
        'name' => 'Timezone incident',
        'occurred_at' => $occurredAt,
    ]);

    $this->get(route('cachet.status-page'))
        ->assertOk()
        ->assertSee($occurredAt->format('Y-m-d H:i').' UTC');
});
