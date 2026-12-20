<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\PhotoResource\Pages;
use App\Models\Category;
use App\Models\Photo;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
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

class PhotoResource extends Resource
{
    protected static ?string $model = Photo::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-camera';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Photo File & Details')
                ->description('Upload from your device or choose from gallery. Empty Alt Text, Caption, and Credit auto-fill from the media file.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('media_id')
                        ->label('Photo File')
                        ->kind('image')
                        ->folder('photos')
                        ->altTarget('alt_text')
                        ->captionTarget('caption')
                        ->creditTarget('credit')
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(200)
                        ->placeholder('e.g. Monsoon Dusk at Sadarghat')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->helperText('URL path: /photography/photos/{slug}'),
                    Select::make('album_id')
                        ->label('Album (Optional)')
                        ->relationship('album', 'title')
                        ->searchable()
                        ->preload(),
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
                        ])->getKey()),
                    TextInput::make('alt_text')
                        ->label('Alt Text')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Concise visual description for accessibility'),
                    TextInput::make('credit')
                        ->label('Credit (Optional)')
                        ->maxLength(160)
                        ->placeholder('KM Dhrubo'),
                    TextInput::make('caption')
                        ->label('Caption (Optional)')
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Story / Context (Optional)')
                        ->rows(3)
                        ->placeholder('Background notes about when and where this frame was made.')
                        ->columnSpanFull(),
                ]),

            Section::make('Location & Privacy')
                ->description('Exact GPS coordinates stay hidden on the public API unless you explicitly enable exposure below.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('location_name')
                        ->label('Location Name')
                        ->maxLength(160)
                        ->placeholder('e.g. Sadarghat, Dhaka'),
                    DateTimePicker::make('taken_at')
                        ->label('Taken At'),
                    TextInput::make('latitude')
                        ->label('Latitude (Optional)')
                        ->numeric()
                        ->placeholder('23.707310'),
                    TextInput::make('longitude')
                        ->label('Longitude (Optional)')
                        ->numeric()
                        ->placeholder('90.409280'),
                    Toggle::make('show_exact_location')
                        ->label('Expose Exact GPS Coordinates Publicly')
                        ->helperText('Keep off to protect sensitive shooting locations.')
                        ->default(false)
                        ->columnSpanFull(),
                ]),

            Section::make('Camera & EXIF Metadata (Optional)')
                ->description('Store optional camera settings (e.g. camera, lens, shutter, aperture, iso).')
                ->collapsed()
                ->columnSpanFull()
                ->schema([
                    KeyValue::make('exif')
                        ->hiddenLabel()
                        ->keyLabel('Property')
                        ->valueLabel('Value'),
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
                        ->label('Featured Photo')
                        ->helperText('Highlight on the homepage and featured strips.'),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['media', 'album', 'category']))
            ->columns([
                ImageColumn::make('thumb')
                    ->label('')
                    ->state(fn (Photo $record): ?string => $record->media?->url())
                    ->imageWidth(64)
                    ->imageHeight(44)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover border border-neutral-500/20'])
                    ->defaultImageUrl('data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="64" height="44" fill="%2318181b"%3E%3Crect width="64" height="44" rx="6"/%3E%3C/svg%3E'),
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(36)
                    ->description(fn (Photo $record): string => implode(' · ', array_filter([
                        $record->album?->title,
                        $record->location_name,
                    ])) ?: 'Standalone Photo'),
                TextColumn::make('taken_at')
                    ->label('Taken')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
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
            ->defaultSort('taken_at', 'desc')
            ->filters([
                SelectFilter::make('album_id')
                    ->label('Album')
                    ->relationship('album', 'title')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (Photo $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (Photo $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (Photo $record): bool => ! $record->trashed())
                        ->action(function (Photo $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Photo published';
                            }
                            $revalidation->revalidate(['photography', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('viewLive')
                        ->label('View Live')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (Photo $record): bool => ! $record->trashed() && $record->status === ContentStatus::Published)
                        ->url(fn (Photo $record): string => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/photography/photos/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['photography', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['photography', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No photos yet')
            ->emptyStateDescription('Upload documentary photographs and optionally assign them to an album.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPhotos::route('/'),
            'create' => Pages\CreatePhoto::route('/create'),
            'edit' => Pages\EditPhoto::route('/{record}/edit'),
        ];
    }
}
