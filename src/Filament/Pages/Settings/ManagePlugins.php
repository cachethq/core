<?php

namespace Cachet\Filament\Pages\Settings;

use Cachet\Cachet;
use Cachet\Concerns\CachetUser;
use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManagePlugins extends Page
{
    protected string $view = 'cachet::filament.pages.settings.manage-plugins';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof CachetUser && $user->isAdmin() && Cachet::canAccessDashboardFeature('plugins');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('cachet::navigation.settings.label');
    }

    public static function getNavigationLabel(): string
    {
        return __('cachet::plugins.title');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    protected function getViewData(): array
    {
        return ['plugins' => app(PluginManager::class)->listing()];
    }

    public function enableAction(): Action
    {
        return $this->pluginAction(true);
    }

    public function disableAction(): Action
    {
        return $this->pluginAction(false);
    }

    private function pluginAction(bool $enable): Action
    {
        $name = $enable ? 'enable' : 'disable';
        $label = __("cachet::plugins.{$name}");

        return Action::make($name)
            ->label($label)
            ->color($enable ? 'primary' : 'danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => $label.' · '.(is_string($arguments['id'] ?? null) ? $arguments['id'] : ''))
            ->action(function (array $arguments, PluginManager $manager) use ($enable): void {
                abort_unless(static::canAccess(), 403);
                abort_unless(is_string($arguments['id'] ?? null), 422);

                $actor = 'user:'.Filament::auth()->user()->getAuthIdentifier();

                try {
                    if ($enable) {
                        $manager->enable($arguments['id'], $actor);
                    } else {
                        $manager->disable($arguments['id'], $actor);
                    }
                } catch (PluginException $exception) {
                    Notification::make()
                        ->title(__('cachet::plugins.'.$exception->getMessage()))
                        ->danger()
                        ->send();
                }
            });
    }
}
