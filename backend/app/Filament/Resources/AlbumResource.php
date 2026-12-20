<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\AlbumResource\Pages;
use App\Models\Album;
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
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class AlbumResource extends Resource
{
    protected static ?string $model = Album::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Album Details')
                ->description('Organize documentary photography series with dates, locations, and categories.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Album Title')
                        ->required()
                        ->maxLength(200)
                        ->placeholder('e.g. Dhaka Street Studies')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->helperText('URL path: /photography/albums/{slug}'),
                    Textarea::make('description')
                        ->label('Description (Optional)')
                        ->rows(3)
                        ->placeholder('Short curatorial note introducing this series.')
                        ->columnSpanFull(),
                    DatePicker::make('event_date')
                        ->label('Series / Event Date')
                        ->default(today()),
                    TextInput::make('location_name')
                        ->label('Location')
                        ->maxLength(160)
                        ->placeholder('e.g. Old Dhaka, Bangladesh'),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('scope', CategoryScope::Photo->value))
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
                            'scope' => CategoryScope::Photo->value,
                        ])->getKey())
                        ->columnSpanFull(),
                ]),

            Section::make('Cover Image')
                ->description('Upload from your device or choose an existing image from your media library.')
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('cover_media_id')
                        ->label('Album Cover')
                        ->kind('image')
                        ->folder('albums')
                        ->columnSpanFull(),
                ]),

            Section::make('Publishing & Placement')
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
                    Toggle::make('is_featured')
                        ->label('Featured Album')
                        ->helperText('Highlight this series on the Photography index.'),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['coverMedia', 'category']))
            ->columns([
                ImageColumn::make('cover_preview')
                    ->label('')
                    ->state(fn (Album $record): ?string => $record->coverMedia?->url())
                    ->imageWidth(68)
                    ->imageHeight(44)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover border border-neutral-500/20'])
                    ->defaultImageUrl('data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="68" height="44" fill="%2318181b"%3E%3Crect width="68" height="44" rx="6"/%3E%3C/svg%3E'),
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(36)
                    ->description(fn (Album $record): string => implode(' · ', array_filter([
                        $record->location_name,
                        $record->category?->name,
                    ])) ?: 'Photography Album'),
                TextColumn::make('event_date')
                    ->label('Date')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('photos_count')
                    ->counts('photos')
                    ->label('Photos')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus|string $state): string => ucfirst($state instanceof ContentStatus ? $state->value : $state)),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->trueColor('primary')
                    ->falseColor('gray')
                    ->toggleable(),
            ])
            ->defaultSort('event_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (Album $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (Album $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (Album $record): bool => ! $record->trashed())
                        ->action(function (Album $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Album published';
                            }
                            $revalidation->revalidate(['photography', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('viewLive')
                        ->label('View Live')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (Album $record): bool => ! $record->trashed() && $record->status === ContentStatus::Published)
                        ->url(fn (Album $record): string => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/photography/albums/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['photography', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['photography', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No albums yet')
            ->emptyStateDescription('Create a photography album to group related documentary images.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAlbums::route('/'),
            'create' => Pages\CreateAlbum::route('/create'),
            'edit' => Pages\EditAlbum::route('/{record}/edit'),
        ];
    }
}
