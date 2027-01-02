<?php

namespace Cachet\Filament\Pages\Settings;

use Cachet\Cachet;
use Cachet\Concerns\CachetUser;
use Cachet\Plugins\PluginConfiguration;
use Cachet\Plugins\PluginException;
use Cachet\Plugins\PluginManager;
use Cachet\Plugins\PluginRegistry;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Js;
use Livewire\Attributes\Locked;

class ManagePlugins extends Page
{
    protected string $view = 'cachet::filament.pages.settings.manage-plugins';

    #[Locked]
    public string $settingsRevision = '';

    #[Locked]
    public array $settingsErrors = [];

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

    public function configureAction(): Action
    {
        $label = __('cachet::plugins.configure');

        return Action::make('configure')
            ->label($label)
            ->color('gray')
            ->modalHeading(fn (array $arguments): string => $label.' · '.$arguments['id'])
            ->schema(function (array $arguments, Action $action): array {
                try {
                    $settings = $this->configuration($arguments);
                    $action->modalSubmitActionLabel(__($settings->form->submit));

                    return $this->settingsFields($settings);
                } catch (PluginException $exception) {
                    $this->pluginError($exception);

                    return [];
                }
            })
            ->mountUsing(function (Action $action, ?Schema $schema, array $arguments): void {
                if (! $schema) {
                    $action->cancel();
                }

                $this->settingsRevision = $this->configuration($arguments)->revision();
                unset($this->settingsErrors[$arguments['id']]);
                $schema->fill();
            })
            ->action(function (array $arguments, array $data, ?Schema $schema): void {
                if (! $schema) {
                    return;
                }

                try {
                    $settings = $this->configuration($arguments);
                    $changes = $this->settingsChanges($settings, $data);
                    $settings->save($changes, 'user:'.Filament::auth()->user()->getAuthIdentifier(), $this->settingsRevision);
                    Notification::make()->title(__('cachet::plugins.saved'))->success()->send();
                } catch (PluginException $exception) {
                    $this->settingsErrors[$arguments['id']] = $exception->getMessage();
                }
            });
    }

    /** Clear deferred passwords before Livewire serializes even a failed submission. */
    public function dehydrateMountedActions(): void
    {
        foreach (array_keys($this->mountedActions) as $index) {
            unset($this->mountedActions[$index]['data']['_secrets']);
        }
    }

    private function configuration(array $arguments): PluginConfiguration
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(is_string($arguments['id'] ?? null), 422);

        return app(PluginRegistry::class)->config($arguments['id']) ?? throw new PluginException('invalid');
    }

    private function settingsFields(PluginConfiguration $settings): array
    {
        $values = $settings->all();
        $fields = [];
        foreach ($settings->form->fields as $field) {
            $key = $field->name;
            $locked = $settings->isLocked($key);
            $stored = $field->type === 'secret' && ! $locked && filled($settings->get($key));
            $help = __($field->help);
            if ($stored) {
                $help = trim($help.' '.__('cachet::plugins.secret_saved'));
            }
            $input = match ($field->type) {
                'text' => TextInput::make($key)->rule('url:http,https', $field->url),
                'textarea' => Textarea::make($key),
                'toggle' => Toggle::make($key),
                'select' => Select::make($key)->options(array_map(__(...), $settings->form->options[$key])),
                'number' => TextInput::make($key)->numeric()->minValue($field->min)->maxValue($field->max),
                'secret' => TextInput::make('_secrets.'.$key)->password()->autocomplete('new-password')->trim(false),
            };

            if (! $locked && isset($settings->form->defaults[$key])) {
                $default = $settings->form->defaults[$key];
                $label = match ($field->type) {
                    'toggle' => __('cachet::plugins.'.($default ? 'enabled' : 'disabled')),
                    'select' => __($settings->form->options[$key][$default]),
                    default => (string) $default,
                };
                $help = trim($help.' '.__('cachet::plugins.default', ['value' => $label]));

                // Stage the reset locally so Cancel and deferred secret inputs still work.
                if ($settings->isStored($key)) {
                    $initial = Js::from($default);
                    $fields[] = Hidden::make('_reset.'.$key)->default(false);
                    $input->hintAction(Action::make('reset_'.$key)
                        ->label(__('cachet::plugins.reset'))
                        ->actionJs("\$set('{$key}', {$initial}); \$set('_reset.{$key}', true)")
                        ->extraAttributes(['x-show' => "! \$get('_reset.{$key}') || String(\$get('{$key}')) !== String({$initial})"]));
                }
            }

            $fields[] = $input->label(__($field->label))
                ->default($values[$key] ?? null)
                ->helperText($locked ? __('cachet::plugins.locked') : $help)
                ->required($field->required && ! $stored && ! $locked)
                ->validatedWhenNotDehydrated(false)
                ->disabled($locked);

            if ($stored) {
                $fields[] = Toggle::make('_remove.'.$key)->label(__('cachet::plugins.remove_secret'));
            }
        }

        return $fields;
    }

    private function settingsChanges(PluginConfiguration $settings, array $data): array
    {
        $changes = [];
        $values = $settings->all();
        foreach ($settings->form->fields as $field) {
            $key = $field->name;
            if ($settings->isLocked($key)) {
                continue;
            }

            if ($field->type === 'secret') {
                if ($data['_remove'][$key] ?? false) {
                    $changes[$key] = null;
                } elseif (filled($data['_secrets'][$key] ?? null)) {
                    $changes[$key] = $data['_secrets'][$key];
                }

                continue;
            }

            // Filament submits the entire form, including untouched inherited values.
            $value = $this->formValue($field->type, $data[$key] ?? null);
            $default = $this->formValue($field->type, $settings->form->defaults[$key] ?? null);
            // Filament shows an unset optional toggle as off, even without a default.
            $unset = $field->type === 'toggle' && ! $field->required ? false : null;
            $current = $this->formValue($field->type, $values[$key] ?? $unset);
            if (($data['_reset'][$key] ?? false) && $default !== null && $value === $default) {
                $changes[$key] = null;
            } elseif ($value !== $current) {
                $changes[$key] = blank($value) ? null : $value;
            }
        }

        return $changes;
    }

    /** Filament returns numeric inputs as floats and select keys as strings. */
    private function formValue(string $type, mixed $value): mixed
    {
        return match (true) {
            $type === 'select' && is_int($value) => (string) $value,
            is_float($value) && $value >= PHP_INT_MIN && $value < PHP_INT_MAX && floor($value) === $value => (int) $value,
            default => $value,
        };
    }

    private function pluginError(PluginException $exception): void
    {
        Notification::make()
            ->title(__('cachet::plugins.'.$exception->getMessage()))
            ->danger()
            ->send();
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
                    $this->pluginError($exception);
                }
            });
    }
}
