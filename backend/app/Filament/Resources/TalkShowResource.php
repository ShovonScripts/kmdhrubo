<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\TalkShowMode;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\TalkShowResource\Pages;
use App\Models\Category;
use App\Models\TalkShow;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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

class TalkShowResource extends Resource
{
    protected static ?string $model = TalkShow::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tv';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Talk Show Details')
                ->description('Core title, program branding, air date, and category.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('headline')
                        ->label('Headline')
                        ->required()
                        ->maxLength(200)
                        ->placeholder('e.g. Media & Society: Navigating Digital Platforms')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->placeholder('media-and-society-roundtable')
                        ->helperText('URL path: /talk-shows/{slug}'),
                    TextInput::make('subheadline')
                        ->label('Subheadline (Optional)')
                        ->maxLength(255)
                        ->placeholder('Short summary line for the show page')
                        ->columnSpanFull(),
                    TextInput::make('program_name')
                        ->label('Program / Show Name')
                        ->maxLength(160)
                        ->placeholder('e.g. Evening Dialogue'),
                    DatePicker::make('show_date')
                        ->label('Show Date')
                        ->default(today())
                        ->required(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('scope', CategoryScope::TalkShow->value))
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
                            'scope' => CategoryScope::TalkShow->value,
                        ])->getKey())
                        ->columnSpanFull(),
                ]),

            Section::make('Video / Link & Thumbnail')
                ->description('Embed a YouTube video directly on the site or link to an external broadcast.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('mode')
                        ->label('Playback Mode')
                        ->options([
                            TalkShowMode::Embed->value => 'Embed (YouTube)',
                            TalkShowMode::External->value => 'External Link',
                        ])
                        ->inline()
                        ->grouped()
                        ->default(TalkShowMode::Embed->value)
                        ->live()
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('youtube_url')
                        ->label('YouTube URL or Video ID')
                        ->maxLength(500)
                        ->placeholder('https://www.youtube.com/watch?v=... or https://youtu.be/...')
                        ->live(onBlur: true)
                        ->required(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::Embed->value)
                        ->rule(function (Get $get) {
                            return function (string $attribute, mixed $value, callable $fail) use ($get): void {
                                if (($get('mode')?->value ?? $get('mode')) !== TalkShowMode::Embed->value || blank($value)) {
                                    return;
                                }
                                if (TalkShow::extractYoutubeId((string) $value) === null) {
                                    $fail('Please enter a valid YouTube link or video ID.');
                                }
                            };
                        })
                        ->visible(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::Embed->value)
                        ->columnSpanFull(),
                    Placeholder::make('youtube_preview')
                        ->label('YouTube Preview')
                        ->content(fn (Get $get) => view('filament.forms.components.youtube-preview', [
                            'youtubeUrl' => $get('youtube_url'),
                        ]))
                        ->visible(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::Embed->value)
                        ->columnSpanFull(),
                    TextInput::make('external_url')
                        ->label('External URL')
                        ->url()
                        ->maxLength(2048)
                        ->placeholder('https://...')
                        ->required(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::External->value)
                        ->visible(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::External->value),
                    TextInput::make('external_source_name')
                        ->label('Broadcast / Source Name')
                        ->maxLength(160)
                        ->placeholder('e.g. BBC Bangla, Channel i')
                        ->visible(fn (Get $get): bool => ($get('mode')?->value ?? $get('mode')) === TalkShowMode::External->value),
                    MediaPicker::make('thumbnail_media_id')
                        ->label('Custom Thumbnail (Optional)')
                        ->kind('image')
                        ->folder('talk-shows')
                        ->helperText('Recommended 16:9 image. Upload from device or choose from gallery.')
                        ->columnSpanFull(),
                ]),

            Section::make('Description & Notes')
                ->description('Show overview, key discussion points, or transcript highlights.')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('description_json')
                        ->hiddenLabel()
                        ->preset('basic')
                        ->columnSpanFull(),
                ]),

            Section::make('Participants')
                ->description('Add guests and hosts featured in this episode (optional).')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Repeater::make('guests')
                        ->label('Guests')
                        ->addActionLabel('Add Guest')
                        ->collapsible()
                        ->defaultItems(0)
                        ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null) ? $state['name'] : 'Guest')
                        ->schema([
                            TextInput::make('name')->required()->placeholder('Guest name'),
                            TextInput::make('title')->placeholder('Role / title'),
                            TextInput::make('organization')->placeholder('Organization'),
                        ]),
                    Repeater::make('hosts')
                        ->label('Hosts')
                        ->addActionLabel('Add Host')
                        ->collapsible()
                        ->defaultItems(0)
                        ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null) ? $state['name'] : 'Host')
                        ->schema([
                            TextInput::make('name')->required()->placeholder('Host name'),
                            TextInput::make('title')->placeholder('Role / title'),
                            TextInput::make('organization')->placeholder('Organization'),
                        ]),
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
                        ->helperText('Auto-set to now if Status is Published and this is left empty.'),
                    Toggle::make('is_featured')
                        ->label('Featured Show')
                        ->helperText('Highlight this appearance on the homepage / featured slots.'),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Optional manual order weight.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['thumbnail', 'category']))
            ->columns([
                ImageColumn::make('thumb_preview')
                    ->label('')
                    ->state(fn (TalkShow $record): ?string => $record->thumbnail?->url()
                        ?? ($record->youtube_id ? "https://i.ytimg.com/vi/{$record->youtube_id}/mqdefault.jpg" : null))
                    ->imageWidth(76)
                    ->imageHeight(44)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover border border-neutral-500/20'])
                    ->defaultImageUrl('data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="76" height="44" fill="%2318181b"%3E%3Crect width="76" height="44" rx="6"/%3E%3C/svg%3E'),
                TextColumn::make('headline')
                    ->label('Headline')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(38)
                    ->description(fn (TalkShow $record): string => implode(' · ', array_filter([
                        $record->program_name ?: $record->external_source_name,
                        $record->category?->name,
                    ])) ?: 'Talk Show'),
                TextColumn::make('mode')
                    ->label('Mode')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (TalkShowMode|string $state): string => ($state instanceof TalkShowMode ? $state->value : $state) === 'embed' ? 'YouTube' : 'External'),
                TextColumn::make('show_date')
                    ->label('Show Date')
                    ->date('M j, Y')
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
            ->defaultSort('show_date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                SelectFilter::make('mode')
                    ->options([
                        TalkShowMode::Embed->value => 'YouTube Embed',
                        TalkShowMode::External->value => 'External Link',
                    ]),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (TalkShow $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (TalkShow $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (TalkShow $record): bool => ! $record->trashed())
                        ->action(function (TalkShow $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Talk show published';
                            }
                            $revalidation->revalidate(['talk-shows', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('viewLive')
                        ->label('View Live')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (TalkShow $record): bool => ! $record->trashed() && $record->status === ContentStatus::Published)
                        ->url(fn (TalkShow $record): string => $record->mode === TalkShowMode::External && $record->external_url
                            ? $record->external_url
                            : rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/talk-shows/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn (RevalidationClient $revalidation) => $revalidation->revalidate(['talk-shows', 'home'])),
                    RestoreAction::make()
                        ->after(fn (RevalidationClient $revalidation) => $revalidation->revalidate(['talk-shows', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No talk shows yet')
            ->emptyStateDescription('Add a YouTube embed or external broadcast appearance to showcase it on your site.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTalkShows::route('/'),
            'create' => Pages\CreateTalkShow::route('/create'),
            'edit' => Pages\EditTalkShow::route('/{record}/edit'),
        ];
    }
}
