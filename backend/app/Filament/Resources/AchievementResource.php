<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AchievementType;
use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Resources\AchievementResource\Pages;
use App\Models\Achievement;
use App\Models\Category;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class AchievementResource extends Resource
{
    protected static ?string $model = Achievement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Achievement Details')
                ->description('Awards, fellowships, speaking honors, and recognitions displayed on /achievements and About.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(220)
                        ->placeholder('e.g. Investigative Journalism Fellowship')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null)
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191),
                    Select::make('type')
                        ->label('Type')
                        ->options(collect(AchievementType::cases())->mapWithKeys(fn (AchievementType $t): array => [$t->value => ucfirst(str_replace('_', ' ', $t->value))])->all())
                        ->default(AchievementType::Award->value)
                        ->required(),
                    TextInput::make('issuer')
                        ->label('Issuer / Organization')
                        ->maxLength(190)
                        ->placeholder('e.g. South Asian Press Institute'),
                    DatePicker::make('achieved_on')
                        ->label('Achieved On')
                        ->default(today())
                        ->required(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('scope', CategoryScope::Achievement->value))
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(100)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, Set $set) => $state ? $set('slug', Str::slug($state)) : null),
                            TextInput::make('slug')->required()->maxLength(120),
                        ])
                        ->createOptionUsing(fn (array $data): int => (int) Category::query()->create([
                            'name' => $data['name'],
                            'slug' => $data['slug'],
                            'scope' => CategoryScope::Achievement->value,
                        ])->getKey()),
                    TextInput::make('url')
                        ->label('Verification URL (Optional)')
                        ->url()
                        ->maxLength(2048)
                        ->placeholder('https://...'),
                    Textarea::make('description')
                        ->label('Description (Optional)')
                        ->rows(3)
                        ->placeholder('Brief context about this award or milestone.')
                        ->columnSpanFull(),
                ]),

            Section::make('Publishing & Display')
                ->description('Leave Published At empty when publishing to use the current time automatically.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published At (UTC)')
                        ->helperText('Auto-set to now if Status is Published and left empty.'),
                    Toggle::make('show_on_timeline')
                        ->label('Show on About Timeline')
                        ->default(true),
                    Toggle::make('is_featured')
                        ->label('Featured Achievement'),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(38)
                    ->description(fn (Achievement $record): string => implode(' · ', array_filter([
                        $record->issuer,
                        $record->category?->name,
                    ])) ?: 'Achievement'),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (AchievementType|string $state): string => ucfirst(str_replace('_', ' ', $state instanceof AchievementType ? $state->value : $state))),
                TextColumn::make('achieved_on')
                    ->label('Date')
                    ->date('M j, Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus|string $state): string => ucfirst($state instanceof ContentStatus ? $state->value : $state)),
                IconColumn::make('show_on_timeline')
                    ->label('Timeline')
                    ->boolean()
                    ->trueColor('primary')
                    ->falseColor('gray'),
            ])
            ->defaultSort('achieved_on', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(AchievementType::cases())->mapWithKeys(fn (AchievementType $t): array => [$t->value => ucfirst(str_replace('_', ' ', $t->value))])->all()),
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TernaryFilter::make('show_on_timeline')->label('Timeline'),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (Achievement $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (Achievement $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (Achievement $record): bool => ! $record->trashed())
                        ->action(function (Achievement $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Achievement published';
                            }
                            $revalidation->revalidate(['achievements', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('openUrl')
                        ->label('Open Verification')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (Achievement $record): bool => filled($record->url))
                        ->url(fn (Achievement $record): string => (string) $record->url, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['achievements', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['achievements', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No achievements yet')
            ->emptyStateDescription('Record awards, fellowships, honors, and speaking milestones.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAchievements::route('/'),
            'create' => Pages\CreateAchievement::route('/create'),
            'edit' => Pages\EditAchievement::route('/{record}/edit'),
        ];
    }
}
