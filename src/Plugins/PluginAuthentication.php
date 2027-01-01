<?php

declare(strict_types=1);

namespace Cachet\Plugins;

use Cachet\Plugin\Capability;
use Cachet\Plugin\Definitions;
use Cachet\Plugins\Auth\Challenge;
use Cachet\Plugins\Auth\CheckPluginSession;
use Cachet\Plugins\Auth\SignInController;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

final class PluginAuthentication
{
    public static function configure(Panel $panel): void
    {
        $panel->middleware([CheckPluginSession::class], isPersistent: true)
            ->livewireComponents([Challenge::class])
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, function () use ($panel): View {
                $methods = [];
                foreach (app(PluginManager::class)->active(Capability::Authentication) as $id => $plugin) {
                    $methods[$id] = rescue(fn () => Definitions::authentication([$plugin])[$id], [], report: false);
                }

                return view('cachet::filament.plugin-auth', compact('panel', 'methods'));
            })
            ->routes(function (): void {
                Route::prefix('login/plugins')->name('auth.plugins.')->group(function (): void {
                    Route::get('challenge', Challenge::class)->name('challenge');
                    Route::post('{plugin}/{connection}', [SignInController::class, 'start'])
                        ->middleware('throttle:5,1,cachet-plugin-start')->name('start');

                    // Only the provider callback accepts cross-site POSTs without a Laravel form token.
                    Route::match(['GET', 'POST'], '{plugin}/{connection}/callback', [SignInController::class, 'callback'])
                        ->withoutMiddleware(VerifyCsrfToken::class)
                        ->middleware('throttle:10,1,cachet-plugin-callback')->name('callback');
                });
            });
    }
}
