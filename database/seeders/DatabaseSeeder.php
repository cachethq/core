<?php

namespace Cachet\Database\Seeders;

use Cachet\Enums\ComponentGroupVisibilityEnum;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ComponentStatusSourceEnum;
use Cachet\Enums\IncidentStatusEnum;
use Cachet\Enums\IncidentTemplateEngineEnum;
use Cachet\Enums\MetricTypeEnum;
use Cachet\Enums\MetricViewEnum;
use Cachet\Enums\ResourceVisibilityEnum;
use Cachet\Models\Component;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;
use Cachet\Models\IncidentTemplate;
use Cachet\Models\Metric;
use Cachet\Models\Schedule;
use Cachet\Models\Update;
use Cachet\Settings\AppSettings;
use Cachet\Settings\CustomizationSettings;
use Cachet\Settings\ThemeSettings;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public const DEMO_EMAIL = 'test@test.com';

    public const DEMO_PASSWORD = 'test123';

    private const UPTIME_HISTORY_DAYS = 90;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reuse the logo across resets and restore it on an empty uploads disk.
        $banner = 'demo/branding/acme-demo.svg';
        $disk = Storage::disk(config('cachet.uploads.disk', 'public'));
        if ($disk->missing($banner) && ! $disk->put($banner, File::get(CACHET_PATH.'resources/svg/acme.svg'))) {
            throw new RuntimeException('Could not store the ACME demo logo.');
        }

        DB::table('api_keys')->truncate();
        DB::table('users')->truncate();
        DB::table('incidents')->truncate();
        DB::table('incident_components')->truncate();
        DB::table('components')->truncate();
        DB::table('component_checks')->truncate();
        DB::table('component_groups')->truncate();
        DB::table('schedule_components')->truncate();
        DB::table('schedules')->truncate();
        DB::table('meta')->truncate();
        DB::table('metrics')->truncate();
        DB::table('metric_points')->truncate();
        DB::table('updates')->truncate();
        DB::table('webhook_attempts')->truncate();
        DB::table('webhook_subscriptions')->truncate();

        /** @var User $userModel */
        $userModel = config('cachet.user_model');

        $user = $userModel::create([
            'name' => 'ACME Support',
            'email' => self::DEMO_EMAIL,
            'password' => bcrypt(self::DEMO_PASSWORD),
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        /** @phpstan-ignore-next-line  argument.type */
        $apiMaintenance = tap(Schedule::create([
            'name' => 'API upgrade',
            'message' => 'API requests may take longer than usual for up to 15 minutes while we add capacity. You can still use the dashboard.',
            'scheduled_at' => now()->addHours(24),
            'completed_at' => null,
        /** @phpstan-ignore-next-line argument.type */
        ]), function (Schedule $schedule) use ($user) {
            $update = new Update([
                'message' => 'We moved the start time back one hour to avoid peak traffic. The schedule shows the new time.',
                'user_id' => $user->id,
            ]);

            $schedule->updates()->save($update);
        });

        /** @phpstan-ignore-next-line  argument.type */
        $databaseUpgrade = tap(Schedule::create([
            'name' => 'Dashboard database upgrade',
            'message' => 'The dashboard was read-only during the upgrade. You can now edit projects again.',
            'published_at' => now()->subDays(3),
            'scheduled_at' => now()->subHours(26),
            'completed_at' => now()->subHours(24),
        /** @phpstan-ignore-next-line argument.type */
        ]), function (Schedule $schedule) use ($user) {
            $update = new Update([
                'message' => 'We are moving projects to the new database. You can view your projects, but edits are paused.',
                'user_id' => $user->id,
                'created_at' => $timestamp = $schedule->scheduled_at->addMinutes(30),
                'updated_at' => $timestamp,
            ]);

            $schedule->updates()->save($update);
        });

        $componentGroup = ComponentGroup::create([
            'name' => 'ACME',
            'collapsed' => ComponentGroupVisibilityEnum::expanded,
            'visible' => ResourceVisibilityEnum::guest,
        ]);

        // Uptime starts at component creation and uses the baseline between incidents and maintenance.
        $today = now()->startOfDay();
        $componentCreatedAt = $today->clone()->subDays(self::UPTIME_HISTORY_DAYS);

        /** @phpstan-ignore-next-line argument.type Larastan bug */
        [$dashboard, $signIn, $api] = $componentGroup->components()->createMany([
            [
                'name' => 'Dashboard',
                'description' => 'View, edit and export projects in your browser.',
                'status' => ComponentStatusEnum::operational,
                'checked' => true,
                'created_at' => $componentCreatedAt,
            ],
            [
                'name' => 'Sign-in',
                'description' => 'Access your account with an email code or single sign-on.',
                'status' => ComponentStatusEnum::operational,
                'checked' => true,
                'created_at' => $componentCreatedAt,
            ],
            [
                'name' => 'API',
                'description' => 'Connect other apps to read and update projects.',
                'status' => ComponentStatusEnum::operational,
                'checked' => true,
                'created_at' => $componentCreatedAt,
            ],
        ]);

        $helpCenter = Component::create([
            'name' => 'Help Center',
            'description' => 'Search guides and troubleshooting articles.',
            'status' => ComponentStatusEnum::operational,
            'checked' => true,
            'created_at' => $componentCreatedAt,
        ]);

        foreach ([$dashboard, $signIn, $api, $helpCenter] as $component) {
            $this->seedDowntime($component, $today);
        }

        $apiMaintenance->components()->attach($api, [
            'component_status' => ComponentStatusEnum::performance_issues,
        ]);

        $databaseUpgrade->components()->attach($dashboard, [
            'component_status' => ComponentStatusEnum::partial_outage,
        ]);

        $metric = Metric::create([
            'name' => DemoMetricSeeder::METRIC_NAME,
            'suffix' => 'req/s',
            'description' => 'Average number of requests the ACME API receives per second.',
            'default_view' => MetricViewEnum::today,
            'calc_type' => MetricTypeEnum::average,
            'display_chart' => true,
            'places' => 2,
            'default_value' => 0,
        ]);

        $metricPointTimestamps = collect(range(30 * 24, 25, -1))->map(fn (int $hours) => now()->subHours($hours))
            ->concat(collect(range(24 * 12, 13, -1))->map(fn (int $intervals) => now()->subMinutes($intervals * 5)))
            ->concat(collect(range(60, 0, -1))->map(fn (int $minutes) => now()->subMinutes($minutes)));

        $metric->metricPoints()->createMany($metricPointTimestamps->map(fn ($timestamp) => [
            'value' => DemoMetricSeeder::valueAt($timestamp),
            'created_at' => $timestamp,
        ])->all());

        tap(Incident::create([
            'name' => 'Help Center search returns no results',
            'message' => 'Search returns an empty list for every query. You can still browse articles by topic.',
            'status' => IncidentStatusEnum::fixed,
            'visible' => ResourceVisibilityEnum::guest,
            'guid' => Str::uuid(),
            'user_id' => $user->id,
            'created_at' => $timestamp = now()->subDays(4),
            'published_at' => $timestamp,
            'updated_at' => $timestamp->copy()->addMinutes(45),
            'occurred_at' => $timestamp,
        ]), function (Incident $incident) use ($user, $helpCenter) {
            $incident->components()->attach($helpCenter, [
                'component_status' => ComponentStatusEnum::partial_outage,
            ]);

            $update = new Update([
                'status' => IncidentStatusEnum::identified,
                'message' => 'A failed update left the search index empty. We are rebuilding it from the published articles.',
                'user_id' => $user->id,
                'created_at' => $timestamp = $incident->created_at->addMinutes(30),
                'updated_at' => $timestamp,
            ]);

            $incident->updates()->save($update);

            $update = new Update([
                'status' => IncidentStatusEnum::fixed,
                'message' => 'We rebuilt the index and confirmed that search finds articles again.',
                'user_id' => $user->id,
                'created_at' => $timestamp = $incident->created_at->addMinutes(45),
                'updated_at' => $timestamp,
            ]);

            $incident->updates()->save($update);
        });

        $incident = Incident::create([
            'name' => 'Project lists load slowly',
            'message' => 'Opening a project list in the dashboard can take up to 30 seconds. Projects are still saving normally.',
            'status' => IncidentStatusEnum::fixed,
            'visible' => ResourceVisibilityEnum::guest,
            'guid' => Str::uuid(),
            'user_id' => $user->id,
            'created_at' => $timestamp = now()->subDays(2),
            'published_at' => $timestamp,
            'updated_at' => $timestamp->copy()->addMinutes(25),
            'occurred_at' => $timestamp,
        ]);

        $incident->components()->attach($dashboard, [
            'component_status' => ComponentStatusEnum::performance_issues,
        ]);

        $incident->updates()->create([
            'status' => IncidentStatusEnum::identified,
            'user_id' => $user->id,
            'message' => 'A recent change made the dashboard fetch each project separately. We are reverting that change.',
            'created_at' => $timestamp = $incident->created_at->addMinutes(15),
            'updated_at' => $timestamp,
        ]);

        $incident->updates()->create([
            'status' => IncidentStatusEnum::fixed,
            'user_id' => $user->id,
            'message' => 'Project lists now load in under a second. Refresh your dashboard if it is still slow.',
            'created_at' => $timestamp = $incident->created_at->addMinutes(25),
            'updated_at' => $timestamp,
        ]);

        $incident = Incident::create([
            'name' => 'Delayed project exports',
            'message' => 'Exports are queued. You don’t need to submit another request.',
            'status' => IncidentStatusEnum::investigating,
            'visible' => ResourceVisibilityEnum::guest,
            'guid' => Str::uuid(),
            'user_id' => $user->id,
            'created_at' => $timestamp = now()->subMinutes(15),
            'published_at' => $timestamp,
            'updated_at' => $timestamp,
            'occurred_at' => $timestamp,
        ]);

        $incident->components()->attach($dashboard, [
            'component_status' => ComponentStatusEnum::performance_issues,
        ]);

        IncidentTemplate::updateOrCreate(['slug' => 'third-party-service-outage'], [
            'name' => 'Third-party service outage',
            'template' => 'An outage at {{ name }} is affecting {{ service }}. You can still {{ workaround }}.',
            'engine' => IncidentTemplateEngineEnum::twig,
        ]);

        $appSettings = app(AppSettings::class);
        $appSettings->name = 'ACME Status';
        $appSettings->about = null;
        $appSettings->show_about = true;
        $appSettings->show_support = true;
        $appSettings->timezone = 'UTC';
        $appSettings->show_timezone = false;
        $appSettings->display_system_status = true;
        $appSettings->only_disrupted_days = false;
        $appSettings->incident_days = 7;
        $appSettings->refresh_rate = null;
        $appSettings->dashboard_login_link = true;
        $appSettings->major_outage_threshold = 25;
        $appSettings->recent_incidents_only = false;
        $appSettings->recent_incidents_days = 7;
        $appSettings->api_enabled = true;
        $appSettings->api_protected = false;
        $appSettings->mcp_enabled = true;
        $appSettings->mcp_protected = false;
        $appSettings->save();

        $customizationSettings = app(CustomizationSettings::class);
        $customizationSettings->header = <<<'HTML'
<script src="https://cdn.usefathom.com/script.js" data-site="NQKCLYJJ" defer></script>
HTML;
        $customizationSettings->footer = '';
        $customizationSettings->stylesheet = '';
        $customizationSettings->save();

        $themeSettings = app(ThemeSettings::class);
        $themeSettings->app_banner = $banner;
        $themeSettings->accent = 'blue';
        $themeSettings->accent_content = 'zinc';
        $themeSettings->accent_pairing = true;
        $themeSettings->save();
    }

    /**
     * Spread recovered outages across the chart without touching the recent demo events.
     */
    private function seedDowntime(Component $component, Carbon $today): void
    {
        foreach ([[7, 29], [30, 59], [60, 85]] as [$minDaysAgo, $maxDaysAgo]) {
            $start = $today->clone()->subDays(random_int($minDaysAgo, $maxDaysAgo))->addMinutes(random_int(0, 21 * 60));
            $end = $start->clone()->addMinutes(random_int(20, 120));
            $outage = random_int(0, 1) === 0 ? ComponentStatusEnum::partial_outage : ComponentStatusEnum::major_outage;

            $component->statusChanges()->createMany([
                [
                    'old_status' => ComponentStatusEnum::operational,
                    'new_status' => $outage,
                    'source' => ComponentStatusSourceEnum::System,
                    'created_at' => $start,
                    'updated_at' => $start,
                ],
                [
                    'old_status' => $outage,
                    'new_status' => ComponentStatusEnum::operational,
                    'source' => ComponentStatusSourceEnum::System,
                    'created_at' => $end,
                    'updated_at' => $end,
                ],
            ]);
        }
    }
}
