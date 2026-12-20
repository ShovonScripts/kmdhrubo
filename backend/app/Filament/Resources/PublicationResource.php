<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\PublicationLinkStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\PublicationResource\Pages;
use App\Models\Category;
use App\Models\Publication;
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

class PublicationResource extends Resource
{
    protected static ?string $model = Publication::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Publication Details')
                ->description('External op-eds, features, interviews, and print or digital press clippings.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('headline')
                        ->label('Headline')
                        ->required()
                        ->maxLength(250)
                        ->placeholder('e.g. Digital Public Spheres and Accountability')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null)
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->placeholder('digital-public-spheres-accountability'),
                    DatePicker::make('published_on')
                        ->label('Published On')
                        ->default(today())
                        ->required(),
                    Select::make('media_organization_id')
                        ->label('Media Outlet')
                        ->relationship('mediaOrganization', 'name')
                        ->createOptionForm([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(160)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, Set $set) => $state ? $set('slug', Str::slug($state)) : null),
                            TextInput::make('slug')->required()->maxLength(191),
                            TextInput::make('website_url')->label('Website URL')->url()->maxLength(2048),
                        ])
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('scope', CategoryScope::Publication->value))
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
                            'scope' => CategoryScope::Publication->value,
                        ])->getKey()),
                    TextInput::make('original_url')
                        ->label('Original Article URL')
                        ->url()
                        ->required()
                        ->maxLength(2048)
                        ->placeholder('https://...')
                        ->rule(function (?Publication $record) {
                            return function (string $attribute, mixed $value, callable $fail) use ($record): void {
                                $hash = hash('sha256', trim((string) $value));
                                $exists = Publication::query()
                                    ->where('original_url_hash', $hash)
                                    ->when($record !== null, fn ($q) => $q->where('id', '!=', $record->id))
                                    ->exists();
                                if ($exists) {
                                    $fail('This publication URL has already been added.');
                                }
                            };
                        })
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Short Excerpt (≤ 300 chars)')
                        ->maxLength(300)
                        ->rows(3)
                        ->placeholder('Brief summary displayed on the Publications index.')
                        ->columnSpanFull(),
                ]),

            Section::make('Thumbnail (Optional)')
                ->description('Upload a local image or reuse one from your media library.')
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('thumbnail_media_id')
                        ->label('Publication Thumbnail')
                        ->kind('image')
                        ->folder('publications')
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
                        ->label('Featured Publication')
                        ->helperText('Highlight on the homepage / featured slots.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['mediaOrganization', 'thumbnail', 'category']))
            ->columns([
                TextColumn::make('headline')
                    ->label('Headline')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(44)
                    ->description(fn (Publication $record): string => implode(' · ', array_filter([
                        $record->mediaOrganization?->name,
                        $record->category?->name,
                    ])) ?: 'Publication'),
                TextColumn::make('published_on')
                    ->label('Date')
                    ->date('M j, Y')
                    ->sortable(),
                TextColumn::make('link_status')
                    ->label('Link')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (PublicationLinkStatus|string|null $state): string => ucfirst($state instanceof PublicationLinkStatus ? $state->value : ($state ?: 'unchecked'))),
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
            ->defaultSort('published_on', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                SelectFilter::make('media_organization_id')
                    ->label('Outlet')
                    ->relationship('mediaOrganization', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (Publication $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (Publication $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (Publication $record): bool => ! $record->trashed())
                        ->action(function (Publication $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Publication published';
                            }
                            $revalidation->revalidate(['publications', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('openOriginal')
                        ->label('Open Original')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Publication $record): string => (string) $record->original_url, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['publications', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['publications', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No publications yet')
            ->emptyStateDescription('Add external articles, op-eds, and media appearances with links to the original outlets.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPublications::route('/'),
            'create' => Pages\CreatePublication::route('/create'),
            'edit' => Pages\EditPublication::route('/{record}/edit'),
        ];
    }
}
