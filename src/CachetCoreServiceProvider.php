<?php

namespace Cachet;

use BladeUI\Icons\Factory;
use Cachet\Badger\BadgerServiceProvider;
use Cachet\Commands\AssetsCommand;
use Cachet\Commands\CheckComponentsCommand;
use Cachet\Commands\DisablePluginCommand;
use Cachet\Commands\EnablePluginCommand;
use Cachet\Commands\ListPluginsCommand;
use Cachet\Commands\MakeUserCommand;
use Cachet\Commands\NotifyCompletedSchedulesCommand;
use Cachet\Commands\NotifyLongRunningIncidentsCommand;
use Cachet\Commands\PublishScheduledCommand;
use Cachet\Commands\SendBeaconCommand;
use Cachet\Commands\SyncPluginsCommand;
use Cachet\Commands\VersionCommand;
use Cachet\Database\Seeders\DatabaseSeeder;
use Cachet\Database\Seeders\DemoMetricSeeder;
use Cachet\Filament\Resources\Users\UserResource;
use Cachet\Listeners\SendWebhookListener;
use Cachet\Listeners\WebhookCallEventListener;
use Cachet\Mcp\CachetServer;
use Cachet\Models\Component;
use Cachet\Models\ComponentCheck;
use Cachet\Models\ComponentGroup;
use Cachet\Models\Incident;
use Cachet\Models\Schedule;
use Cachet\Models\Subscriber;
use Cachet\Models\WebhookAttempt;
use Cachet\Plugin\PluginState;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Cachet\Plugins\PluginSettingsCache;
use Cachet\Plugins\PluginViews;
use Cachet\Policies\SubscriberPolicy;
use Cachet\Policies\UserResourcePolicy;
use Cachet\Settings\AppSettings;
use Cachet\Settings\MailSettings;
use Cachet\View\Components\Cachet as StatusPage;
use Cachet\View\Components\StatusBar;
use Cachet\View\Composers\MailThemeComposer;
use Cachet\View\RenderHook;
use Cachet\View\ViewManager;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Dedoc\Scramble\Support\Generator\Server;
use Dedoc\Scramble\Support\RouteInfo;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Mcp\Facades\Mcp;
use Spatie\WebhookServer\Events\WebhookCallFailedEvent;
use Spatie\WebhookServer\Events\WebhookCallSucceededEvent;

class CachetCoreServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! defined('CACHET_PATH')) {
            define('CACHET_PATH', dirname(__DIR__).'/');
        }

        $this->app->singleton(Cachet::class);
        $this->app->singleton(ViewManager::class);
        $this->app->bind(PluginState::class, PluginManager::class);
        $this->app->singleton(PluginRegistry::class);
        $this->app->scoped(PluginSettingsCache::class);
        $this->app->scoped(PluginViews::class);
        $this->app->scoped(Status::class);

        // The banner and favicon share the viewer's status, independently of the public SVG badge.
        $this->app->scoped('cachet.status-page.status', fn () => new Status(auth()->check()));
        $this->app->when([StatusPage::class, StatusBar::class])
            ->needs(Status::class)->give('cachet.status-page.status');

        $this->app->register(BadgerServiceProvider::class);

        $this->configureSettingsCache();
    }

    /**
     * Enable spatie/laravel-settings' cache so settings are not read from the
     * database on every request. The cache is refreshed automatically when
     * settings are saved. Must run during registration, before the dashboard
     * panel provider resolves any settings.
     */
    private function configureSettingsCache(): void
    {
        if (config('cachet.settings_cache', true)) {
            config()->set('settings.cache.enabled', true);
        }
    }

    /**
     * Configure Laravel to respect forwarded request headers from Cachet's trusted proxies.
     */
    private function configureTrustedProxies(): void
    {
        $trustedProxies = config('cachet.trusted_proxies');

        if ($trustedProxies) {
            TrustProxies::at($trustedProxies);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->configurationIsCached()) {
            $this->mergeConfigFrom(__DIR__.'/../config/cachet.php', 'cachet');
        }

        $this->configureTrustedProxies();
        $this->registerPolicies();

        Route::middlewareGroup('cachet', config('cachet.middleware', []));
        Route::middlewareGroup('cachet:api', config('cachet.api_middleware', []));
        Route::middlewareGroup('cachet:mcp', config('cachet.mcp_middleware', []));

        Relation::morphMap([
            'component' => Component::class,
            'component_group' => ComponentGroup::class,
            'incident' => Incident::class,
            'schedule' => Schedule::class,
            'subscriber' => Subscriber::class,
        ]);

        $this->registerCommands();
        $this->registerSchedules();
        $this->registerResources();
        $this->registerPublishing();
        $this->registerBladeComponents();
        $this->configureMail();

        Event::listen([
            'Cachet\Events\Incidents\*',
            'Cachet\Events\Components\*',
            'Cachet\Events\Subscribers\*',
            'Cachet\Events\Metrics\*',
            'Cachet\Events\Schedules\*',
        ], SendWebhookListener::class);
        Event::listen([WebhookCallSucceededEvent::class, WebhookCallFailedEvent::class], WebhookCallEventListener::class);
        Event::listen(TransactionRolledBack::class, static function (): void {
            app()->forgetInstance(PluginSettingsCache::class);
        });

        FilamentColor::register([
            'cachet' => Color::generateV3Palette('rgb(4, 193, 71)'),
        ]);

        $this->configureScramble();
    }

    /**
     * Scope user permissions to the dashboard without replacing the host's user policy.
     */
    private function registerPolicies(): void
    {
        Gate::policy(UserResource::class, UserResourcePolicy::class);
        Gate::policy(Subscriber::class, SubscriberPolicy::class);
    }

    /**
     * Register the package's resources such as routes, migrations, etc.
     */
    private function registerResources(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cachet');

        if (config('cachet.run_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'cachet');

        $this->configureRateLimiting();
        $this->registerRoutes();
    }

    /**
     * Override the application's mail configuration with Cachet's mail settings, when configured.
     *
     * Deferred until the mailer is first resolved so requests that never send
     * mail do not pay for loading the mail settings.
     *
     * Wrapped in rescue() so a missing settings table (pre-setup, pre-migration) is not fatal.
     */
    private function configureMail(): void
    {
        $this->callAfterResolving('mail.manager', function (): void {
            $this->applyMailSettings();
        });
    }

    private function applyMailSettings(): void
    {
        rescue(function (): void {
            $settings = $this->app->make(MailSettings::class);

            if ($settings->from_address !== null) {
                config()->set('mail.from.address', $settings->from_address);
            }

            if ($settings->from_name !== null) {
                config()->set('mail.from.name', $settings->from_name);
            }

            if (! $settings->configured()) {
                return;
            }

            config()->set('mail.mailers.cachet', $settings->toMailerConfig());
            config()->set('mail.default', 'cachet');
        }, report: false);
    }

    /**
     * Configure the rate limiting for the application.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('cachet-api', function ($request) {
            return Limit::perMinute(config('cachet.api_rate_limit', 300))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('cachet-mcp', function ($request) {
            return Limit::perMinute(config('cachet.mcp_rate_limit', 300))
                ->by($request->user('sanctum')?->getKey() ?: $request->ip());
        });
    }

    /**
     * Register Cachet's routes.
     */
    private function registerRoutes(): void
    {
        $this->callAfterResolving('router', function (Router $router, Application $application) {
            $router->group([
                'domain' => config('cachet.domain'),
                'as' => 'cachet.api.',
                'prefix' => Cachet::path().'/api',
                'middleware' => ['cachet:api', 'throttle:cachet-api'],
            ], function (Router $router) {
                $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
            });

            if ($application->runningInConsole() || ! $application->routesAreCached()) {
                $router->group([
                    'domain' => config('cachet.domain'),
                    'as' => 'cachet.mcp.',
                    'prefix' => Cachet::path().'/mcp',
                    'middleware' => ['cachet:mcp', 'throttle:cachet-mcp'],
                ], function () {
                    Mcp::web('/', CachetServer::class)->name('server');
                });
            }

            Cachet::routes()
                ->register();
        });
    }

    /**
     * Register the package's publishable resources.
     */
    private function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/cachet.php' => config_path('cachet.php'),
        ], ['cachet', 'cachet-config']);

        $this->publishes([
            __DIR__.'/../resources/views/status-page/index.blade.php' => resource_path('views/vendor/cachet/status-page/index.blade.php'),
        ], ['cachet', 'cachet-views']);

        $this->publishes([
            __DIR__.'/../public/' => public_path('vendor/cachethq/cachet'),
        ], ['cachet', 'cachet-assets']);
    }

    /**
     * Register the package's Blade components.
     */
    private function registerBladeComponents(): void
    {
        view()->share('appSettings', app(AppSettings::class));
        view()->composer('cachet::mail.*', MailThemeComposer::class);
        Blade::componentNamespace('Cachet\\View\\Components', 'cachet');

        $this->callAfterResolving(ViewManager::class, static function (ViewManager $views): void {
            if (Cachet::demoMode()) {
                $views->registerRenderHook(
                    RenderHook::STATUS_PAGE_STATUS_SUMMARY_AFTER,
                    static fn (): string => view('cachet::components.demo-callout')->render(),
                );
            }
        });

        $this->callAfterResolving(Factory::class, function (Factory $factory) {
            $factory->add('cachet', [
                'path' => __DIR__.'/../resources/svg',
                'prefix' => 'cachet',
            ]);
        });
    }

    /**
     * Register the package's commands.
     */
    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                AssetsCommand::class,
                CheckComponentsCommand::class,
                DisablePluginCommand::class,
                EnablePluginCommand::class,
                ListPluginsCommand::class,
                SyncPluginsCommand::class,
                MakeUserCommand::class,
                NotifyCompletedSchedulesCommand::class,
                NotifyLongRunningIncidentsCommand::class,
                PublishScheduledCommand::class,
                SendBeaconCommand::class,
                VersionCommand::class,
            ]);

            AboutCommand::add('Cachet', fn () => [
                'Beacon' => AboutCommand::format(config('cachet.beacon'), console: fn ($value) => $value ? '<fg=yellow;options=bold>ENABLED</>' : 'OFF'),
                'Enabled' => AboutCommand::format(config('cachet.enabled'), console: fn ($value) => $value ? '<fg=yellow;options=bold>ENABLED</>' : 'OFF'),
                'Install ID' => app(AppSettings::class)->install_id,
                'Version' => app(Cachet::class)->version(),
            ]);
        }
    }

    /**
     * Register the package's schedules.
     */
    private function registerSchedules(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        if (! config('cachet.register_schedules', true)) {
            return;
        }

        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);
            $demoMode = fn () => Cachet::demoMode();

            $schedule->command('cachet:beacon')->daily()->when(fn () => config('cachet.beacon'));

            $schedule->command('cachet:notify-long-running-incidents')->hourly();

            $schedule->command('cachet:notify-completed-schedules')->everyFiveMinutes();

            $schedule->command('cachet:publish-scheduled')->everyMinute();

            $schedule->command('model:prune', [
                '--model' => [WebhookAttempt::class, ComponentCheck::class],
            ])->daily();

            $schedule->command('db:seed', [
                '--class' => DatabaseSeeder::class,
                '--force',
            ])->everyThirtyMinutes()->when($demoMode);

            $schedule->command('db:seed', [
                '--class' => DemoMetricSeeder::class,
                '--force',
            ])->everyMinute()->when($demoMode);
        });
    }

    /**
     * Scramble is installed as dev dependency hence the class existence check.
     */
    private function configureScramble(): void
    {
        if (! class_exists(Scramble::class)) {
            return;
        }

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->info->description = 'API documentation for Cachet, the open source, self-hosted status page system.';

                $openApi->addServer(Server::make('https://v3.cachethq.io/api')->setDescription('The Cachet v3 demo server.'));
                $openApi->secure(SecurityScheme::http('bearer'));
            })
            ->withOperationTransformers(function (Operation $operation, RouteInfo $routeInfo) {
                $hasAuthMiddleware = collect($routeInfo->route->gatherMiddleware())->contains(fn ($m) => Str::startsWith($m, 'auth:'));

                if (! $hasAuthMiddleware) {
                    $operation->security = [];
                }
            });
    }
}
