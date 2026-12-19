<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'Access & Security';

    protected static ?string $navigationLabel = 'Activity Logs';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('activity_log.view');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('causer'))
            ->columns([
                TextColumn::make('log_name')
                    ->label('Module')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => ucwords(str_replace(['_', '-'], ' ', $state ?: 'default')))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event')
                    ->label('Event')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ucfirst($state ?: 'recorded'))
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('Target')
                    ->formatStateUsing(function (?string $state, Activity $record): string {
                        if (! $state) {
                            return 'System';
                        }

                        return ucwords(str_replace('_', ' ', class_basename($state))).' #'.$record->subject_id;
                    })
                    ->badge()
                    ->color('gray'),
                TextColumn::make('causer.name')
                    ->label('Actor')
                    ->placeholder('System / Automated')
                    ->description(fn (Activity $record): ?string => $record->causer?->email ?? null)
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('When')
                    ->since()
                    ->tooltip(fn (Activity $record): ?string => $record->created_at?->format('Y-m-d H:i:s'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('Module')
                    ->options(fn (): array => Activity::query()
                        ->whereNotNull('log_name')
                        ->distinct()
                        ->orderBy('log_name')
                        ->pluck('log_name')
                        ->mapWithKeys(fn (string $name): array => [$name => ucwords(str_replace(['_', '-'], ' ', $name))])
                        ->all()),
                SelectFilter::make('event')
                    ->label('Event')
                    ->options(fn (): array => Activity::query()
                        ->whereNotNull('event')
                        ->distinct()
                        ->orderBy('event')
                        ->pluck('event')
                        ->mapWithKeys(fn (string $event): array => [$event => ucfirst($event)])
                        ->all()),
                SelectFilter::make('causer_id')
                    ->label('Actor')
                    ->options(fn (): array => User::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query
                            ->where('causer_type', 'user')
                            ->where('causer_id', (int) $data['value']);
                    }),
            ])
            ->recordActions([
                Action::make('inspect')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading('Activity Log Details')
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (Activity $record) => view('filament.pages.activity-log-detail', ['record' => $record])),
            ])
            ->emptyStateHeading('No activity logged yet')
            ->emptyStateDescription('Edits to posts, users, roles, settings, and admin logins will appear here automatically.')
            ->defaultSort('created_at', 'desc')
            ->striped(false)
            ->paginated([15, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
