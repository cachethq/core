<?php

namespace Cachet\Filament\Resources\Schedules;

use Cachet\Actions\Update\CreateUpdate;
use Cachet\Cachet;
use Cachet\Data\Requests\ScheduleUpdate\CreateScheduleUpdateRequestData;
use Cachet\Enums\ComponentStatusEnum;
use Cachet\Enums\ScheduleStatusEnum;
use Cachet\Filament\Components\ComponentOptions;
use Cachet\Filament\Resources\Schedules\Pages\CreateSchedule;
use Cachet\Filament\Resources\Schedules\Pages\EditSchedule;
use Cachet\Filament\Resources\Schedules\Pages\ListSchedules;
use Cachet\Filament\Resources\Schedules\RelationManagers\ComponentsRelationManager;
use Cachet\Filament\Resources\Updates\RelationManagers\UpdatesRelationManager;
use Cachet\Models\Schedule;
use Cachet\QueryBuilders\ScheduleBuilder;
use Cachet\Settings\MailSettings;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleResource extends Resource
{
    protected static ?string $model = Schedule::class;

    protected static string|\BackedEnum|null $navigationIcon = 'cachet-maintenance';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->columns(2)->schema([
                    TextInput::make('name')
                        ->label(__('cachet::schedule.form.name_label'))
                        ->required()
                        ->maxLength(255)
                        ->autocomplete(false)
                        ->columnSpanFull(),
                    DateTimePicker::make('scheduled_at')
                        ->label(__('cachet::schedule.form.scheduled_at_label'))
                        ->helperText(__('cachet::schedule.form.scheduled_at_helper'))
                        ->native(false) // Fixes #288 (Filament DateTimePicker does not display time selection on Firefox)
                        ->required(),
                    DateTimePicker::make('completed_at')
                        ->label(__('cachet::schedule.form.completed_at_label'))
                        ->helperText(__('cachet::schedule.form.completed_at_helper'))
                        ->native(false), // Fixes #288 (Filament DateTimePicker does not display time selection on Firefox)
                    MarkdownEditor::make('message')
                        ->label(__('cachet::schedule.form.message_label'))
                        ->columnSpanFull(),
                    Select::make('tags')
                        ->relationship('tags', 'name')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->createOptionForm([TextInput::make('name')->required()->maxLength(255)])
                        ->columnSpanFull(),
                    Repeater::make('scheduleComponents')
                        ->visibleOn('create')
                        ->relationship()
                        ->defaultItems(0)
                        ->addActionLabel(__('cachet::schedule.form.add_component.action_label'))
                        ->schema([
                            Select::make('component_id')
                                ->label(__('cachet::schedule.form.add_component.component_label'))
                                ->preload()
                                ->required()
                                ->options(fn (): array => ComponentOptions::forSelect())
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            ToggleButtons::make('component_status')
                                ->label(__('cachet::schedule.form.add_component.status_label'))
                                ->inline()
                                ->options(ComponentStatusEnum::class)
                                ->default(ComponentStatusEnum::under_maintenance->value)
                                ->required(),
                        ])
                        ->label(__('cachet::schedule.form.add_component.header'))
                        ->columnSpanFull(),
                ])->columnSpan(3),
                Section::make()->schema([
                    DateTimePicker::make('published_at')
                        ->label(__('cachet::schedule.form.published_at_label'))
                        ->helperText(__('cachet::schedule.form.published_at_helper'))
                        ->native(false), // Fixes #288 (Filament DateTimePicker does not display time selection on Firefox)
                    Toggle::make('notifications')
                        ->label(__('cachet::schedule.form.notify_subscribers_label'))
                        ->helperText(__('cachet::schedule.form.notifications_helper'))
                        ->visible(fn (): bool => app(MailSettings::class)->allow_subscribers),
                ])->columnSpan(1),
                Section::make()->schema([
                    KeyValue::make('meta')
                        ->label(__('cachet::schedule.form.meta_label'))
                        ->columnSpanFull(),
                ])->columnSpanFull(),
            ])
            ->columns(4);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('cachet::schedule.list.headers.name'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('cachet::schedule.list.headers.status'))
                    ->badge()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        // Sort against the same application clock as the status badges.
                        $now = now();

                        return $query->orderByRaw(
                            "case when scheduled_at > ? then ? when completed_at is null or completed_at > ? then ? else ? end {$direction}",
                            [$now, ScheduleStatusEnum::upcoming->value, $now, ScheduleStatusEnum::in_progress->value, ScheduleStatusEnum::complete->value],
                        );
                    }),
                TextColumn::make('scheduled_at')
                    ->label(__('cachet::schedule.list.headers.scheduled_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label(__('cachet::schedule.list.headers.published_at'))
                    ->dateTime()
                    ->placeholder(__('cachet::schedule.list.published_now'))
                    ->badge()
                    ->color(fn (Schedule $record): string => $record->isPublished() ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->label(__('cachet::schedule.list.headers.completed_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('cachet::schedule.list.headers.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('cachet::schedule.list.headers.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label(__('cachet::schedule.list.headers.deleted_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('unpublished')
                    ->label(__('cachet::schedule.list.filters.scheduled'))
                    ->query(fn (ScheduleBuilder $query): ScheduleBuilder => $query->unpublished()),
            ])
            ->recordActions([
                static::recordUpdateAction(),
                Action::make('complete')
                    ->disabled(fn (Schedule $record): bool => $record->status === ScheduleStatusEnum::complete)
                    ->label(__('cachet::schedule.list.actions.complete'))
                    ->schema([
                        DateTimePicker::make('completed_at')
                            ->required(),
                    ])
                    ->color('success')
                    ->action(fn (Schedule $record, array $data) => $record->update(['completed_at' => $data['completed_at']])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading(__('cachet::schedule.list.empty_state.heading'))
            ->emptyStateDescription(__('cachet::schedule.list.empty_state.description'));
    }

    /**
     * The action for recording a new schedule update, shared by the schedules table and edit page.
     */
    public static function recordUpdateAction(): Action
    {
        return Action::make('add-update')
            ->disabled(fn (Schedule $record) => $record->status === ScheduleStatusEnum::complete)
            ->label(__('cachet::schedule.list.actions.record_update'))
            ->color('info')
            ->action(function (CreateUpdate $createUpdate, Schedule $record, array $data) {
                $createUpdate->handle($record, CreateScheduleUpdateRequestData::from($data), Cachet::user());

                Notification::make()
                    ->title(__('cachet::schedule.add_update.success_title'))
                    ->body(__('cachet::schedule.add_update.success_body', ['name' => $record->name]))
                    ->success()
                    ->send();
            })
            ->schema([
                MarkdownEditor::make('message')
                    ->label(__('cachet::schedule.add_update.form.message_label'))
                    ->required(),

                DateTimePicker::make('completed_at')
                    ->label(__('cachet::schedule.add_update.form.completed_at_label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchedules::route('/'),
            'create' => CreateSchedule::route('/create'),
            'edit' => EditSchedule::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            ComponentsRelationManager::class,
            UpdatesRelationManager::class,
        ];
    }

    public static function getLabel(): ?string
    {
        return trans_choice('cachet::schedule.resource_label', 1);
    }

    public static function getPluralLabel(): ?string
    {
        return trans_choice('cachet::schedule.resource_label', 2);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Schedule::inTheFuture()->count();
    }

    public static function getNavigationBadgeColor(): string
    {
        if ((int) static::getNavigationBadge() > 0) {
            return 'warning';
        }

        return 'success';
    }
}
