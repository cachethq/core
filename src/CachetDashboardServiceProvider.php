<?php

namespace Cachet;

use Cachet\Filament\MultiFactor\AppAuthentication;
use Cachet\Filament\Pages\EditProfile;
use Cachet\Http\Middleware\AuthenticateSession;
use Cachet\Http\Middleware\SetAppLocale;
use Cachet\Plugins\Auth\LocalLogin;
use Cachet\Plugins\PluginAuthentication;
use Cachet\Plugins\PluginDashboard;
use Cachet\Settings\AppSettings;
use Filament\FontProviders\LocalFontProvider;
use Filament\Forms\Components\Toggle;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Components\Section;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ToggleColumn;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CachetDashboardServiceProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel
            ->id('cachet')
            ->font(
                'ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"',
                provider: LocalFontProvider::class,
            )
            ->default()
            ->login(LocalLogin::class)
            ->passwordReset()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->profile(EditProfile::class)
            ->brandLogo(fn () => view('cachet::filament.brand-logo'))
            ->brandLogoHeight('2rem')
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::generateV3Palette('rgb(4, 193, 71)'),
                'purple' => Color::Purple,
                'gray' => Color::Zinc,
            ])
            ->favicon('/vendor/cachethq/cachet/favicon.ico')
            ->viteTheme('resources/css/dashboard/theme.css', 'vendor/cachethq/cachet/build')
            ->discoverResources(__DIR__.'/Filament/Resources', 'Cachet\\Filament\\Resources')
            ->discoverPages(__DIR__.'/Filament/Pages', 'Cachet\\Filament\\Pages')
            ->discoverWidgets(__DIR__.'/Filament/Widgets', 'Cachet\\Filament\\Widgets')
            ->navigationGroups([
                NavigationGroup::make()
                    ->label(fn (): string => __('cachet::navigation.settings.label'))
                    ->collapsed()
                    ->icon('cachet-settings'),
                NavigationGroup::make()
                    ->label(fn (): string => __('cachet::navigation.integrations.label'))
                    ->collapsed(),
                NavigationGroup::make()
                    ->label(fn (): string => __('cachet::navigation.resources.label'))
                    ->collapsible(false),
            ])
            ->navigationItems([
                NavigationItem::make()
                    ->label(fn (): string => __('cachet::navigation.resources.items.status_page'))
                    ->url(Cachet::path())
                    ->group(fn (): string => __('cachet::navigation.resources.label'))
                    ->icon('cachet-component-performance-issues'),
                NavigationItem::make()
                    ->label(fn (): string => __('cachet::navigation.resources.items.documentation'))
                    ->url('https://cachethq.io/docs/?ref=cachet-dashboard')
                    ->group(fn (): string => __('cachet::navigation.resources.label'))
                    ->icon(Heroicon::OutlinedBookOpen),
                NavigationItem::make()
                    ->label(fn (): string => __('cachet::navigation.resources.items.discord'))
                    ->url('https://discord.gg/gUv2qySfCU')
                    ->group(fn (): string => __('cachet::navigation.resources.label'))
                    ->icon('cachet-discord'),
                NavigationItem::make()
                    ->label(fn (): string => __('cachet::navigation.resources.items.sponsor'))
                    ->url('https://github.com/sponsors/cachethq')
                    ->group(fn (): string => __('cachet::navigation.resources.label'))
                    ->icon(Heroicon::OutlinedHeart),
            ])
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn () => view('cachet::filament.widgets.add-incident-button'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SetAppLocale::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->path(Cachet::dashboardPath())
            ->bootUsing(function (): void {
                Section::configureUsing(fn (Section $section) => $section->columnSpanFull());
                Toggle::configureUsing(fn (Toggle $toggle) => $toggle
                    ->onIcon(Heroicon::Check)
                    ->offIcon(Heroicon::XMark));
                ToggleColumn::configureUsing(fn (ToggleColumn $toggle) => $toggle
                    ->onIcon(Heroicon::Check)
                    ->offIcon(Heroicon::XMark));

                FilamentTimezone::set(function (): ?string {
                    $timezone = rescue(fn () => app(AppSettings::class)->timezone, null, report: false);

                    return $timezone === '-' ? null : $timezone;
                });
            });

        PluginAuthentication::configure($panel);
        PluginDashboard::configure($panel);

        return $panel;
    }
}
