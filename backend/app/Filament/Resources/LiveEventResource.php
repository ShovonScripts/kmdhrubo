<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ContentStatus;
use App\Enums\LiveEventState;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\LiveEventResource\Pages;
use App\Models\LiveEvent;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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

class LiveEventResource extends Resource
{
    protected static ?string $model = LiveEvent::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Live Events';

    protected static ?string $modelLabel = 'Live Event';

    protected static ?string $pluralModelLabel = 'Live Events';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event Details')
                ->description('Title, schedule, live status, and location/platform information.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Event Title')
                        ->required()
                        ->maxLength(200)
                        ->placeholder('e.g. Live Dialogue: Future of Digital Journalism')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->placeholder('live-dialogue-digital-journalism')
                        ->helperText('URL path: /live-events/{slug}'),
                    Textarea::make('summary')
                        ->label('Short Summary')
                        ->rows(2)
                        ->maxLength(400)
                        ->placeholder('Brief teaser shown on the Live Events listing and homepage spotlight.')
                        ->columnSpanFull(),
                    DateTimePicker::make('starts_at')
                        ->label('Start Date & Time')
                        ->required()
                        ->native(false)
                        ->seconds(false),
                    DateTimePicker::make('ends_at')
                        ->label('End Date & Time (Optional)')
                        ->native(false)
                        ->seconds(false)
                        ->afterOrEqual('starts_at'),
                    TextInput::make('timezone')
                        ->label('Timezone')
                        ->default('Asia/Dhaka')
                        ->maxLength(64)
                        ->placeholder('Asia/Dhaka'),
                    ToggleButtons::make('event_state')
                        ->label('Event State')
                        ->options([
                            LiveEventState::Upcoming->value => 'Auto / Upcoming',
                            LiveEventState::Live->value => 'Live Now',
                            LiveEventState::Ended->value => 'Ended',
                        ])
                        ->inline()
                        ->grouped()
                        ->default(LiveEventState::Upcoming->value)
                        ->required(),
                    TextInput::make('location')
                        ->label('Venue / Location (Optional)')
                        ->maxLength(191)
                        ->placeholder('e.g. Dhaka, Bangladesh or Online'),
                    TextInput::make('platform')
                        ->label('Platform / Broadcaster (Optional)')
                        ->maxLength(120)
                        ->placeholder('e.g. YouTube Live, Facebook Live, Zoom'),
                ]),

            Section::make('Cover Image & YouTube Stream / Link')
                ->description('Upload an event cover image, add a YouTube live/video URL, or use both together.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('cover_media_id')
                        ->label('Event Cover Image (Optional)')
                        ->kind('image')
                        ->folder('/events')
                        ->helperText('Recommended 16:9 image. Used as the event card and poster frame.')
                        ->columnSpanFull(),
                    TextInput::make('youtube_url')
                        ->label('YouTube Live / Video URL or ID (Optional)')
                        ->maxLength(500)
                        ->placeholder('https://www.youtube.com/watch?v=... or https://www.youtube.com/live/...')
                        ->live(onBlur: true)
                        ->rule(function () {
                            return function (string $attribute, mixed $value, callable $fail): void {
                                if (blank($value)) {
                                    return;
                                }
                                if (LiveEvent::extractYoutubeId((string) $value) === null) {
                                    $fail('Please enter a valid YouTube link or video ID.');
                                }
                            };
                        })
                        ->columnSpanFull(),
                    Placeholder::make('youtube_preview')
                        ->label('YouTube Preview')
                        ->content(fn (Get $get) => view('filament.forms.components.youtube-preview', [
                            'youtubeUrl' => $get('youtube_url'),
                        ]))
                        ->visible(fn (Get $get): bool => filled($get('youtube_url')))
                        ->columnSpanFull(),
                    TextInput::make('external_url')
                        ->label('Registration / Watch Link (Optional)')
                        ->url()
                        ->maxLength(2048)
                        ->placeholder('https://...'),
                    TextInput::make('cta_label')
                        ->label('Button Label (Optional)')
                        ->maxLength(60)
                        ->placeholder('Watch Live / Register Now'),
                ]),

            Section::make('Full Event Description')
                ->description('Agenda, speakers, notes, or details shown on the event page.')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('description_json')
                        ->hiddenLabel()
                        ->preset('basic')
                        ->columnSpanFull(),
                ]),

            Section::make('Publishing & Placement')
                ->description('Control visibility and whether this event is highlighted on the homepage.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Published->value)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published At')
                        ->helperText('Auto-set to now if Status is Published and left empty.'),
                    Toggle::make('is_featured')
                        ->label('Featured Event')
                        ->helperText('Highlight this event on the homepage.'),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['cover']))
            ->columns([
                ImageColumn::make('thumb_preview')
                    ->label('')
                    ->state(fn (LiveEvent $record): ?string => $record->cover?->url()
                        ?? ($record->youtube_id ? "https://i.ytimg.com/vi/{$record->youtube_id}/mqdefault.jpg" : null))
                    ->imageWidth(76)
                    ->imageHeight(44)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover border border-neutral-500/20'])
                    ->defaultImageUrl('data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="76" height="44" fill="%2318181b"%3E%3Crect width="76" height="44" rx="6"/%3E%3C/svg%3E'),
                TextColumn::make('title')
                    ->label('Event')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(40)
                    ->description(fn (LiveEvent $record): string => implode(' · ', array_filter([
                        $record->platform,
                        $record->location,
                    ])) ?: 'Live Event'),
                TextColumn::make('starts_at')
                    ->label('Event Date')
                    ->dateTime('M j, Y g:i A')
                    ->sortable(),
                TextColumn::make('effective_state')
                    ->label('Live State')
                    ->badge()
                    ->state(fn (LiveEvent $record): string => $record->effectiveState())
                    ->color(fn (string $state): string => match ($state) {
                        'live' => 'danger',
                        'upcoming' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'live' => 'LIVE NOW',
                        'upcoming' => 'Upcoming',
                        default => 'Ended',
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus|string $state): string => ucfirst($state instanceof ContentStatus ? $state->value : $state)),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(),
            ])
            ->defaultSort('starts_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                SelectFilter::make('event_state')
                    ->label('State')
                    ->options([
                        LiveEventState::Upcoming->value => 'Upcoming',
                        LiveEventState::Live->value => 'Live Now',
                        LiveEventState::Ended->value => 'Ended',
                    ]),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('markLive')
                        ->label(fn (LiveEvent $record): string => $record->event_state === LiveEventState::Live ? 'Set Auto / Upcoming' : 'Go Live Now')
                        ->icon('heroicon-o-signal')
                        ->visible(fn (LiveEvent $record): bool => ! $record->trashed())
                        ->action(function (LiveEvent $record, RevalidationClient $revalidation): void {
                            $goingLive = $record->event_state !== LiveEventState::Live;
                            $record->update([
                                'event_state' => $goingLive ? LiveEventState::Live : LiveEventState::Upcoming,
                                'status' => $goingLive ? ContentStatus::Published : $record->status,
                                'published_at' => $record->published_at ?? now(),
                            ]);
                            $revalidation->revalidate(['live-events', 'home']);
                            Notification::make()->title($goingLive ? 'Event is now LIVE!' : 'Event state reset')->success()->send();
                        }),
                    Action::make('viewLive')
                        ->label('View on Site')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (LiveEvent $record): bool => ! $record->trashed() && $record->status === ContentStatus::Published)
                        ->url(fn (LiveEvent $record): string => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/live-events/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn (RevalidationClient $revalidation) => $revalidation->revalidate(['live-events', 'home'])),
                    RestoreAction::make()
                        ->after(fn (RevalidationClient $revalidation) => $revalidation->revalidate(['live-events', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No live events yet')
            ->emptyStateDescription('Schedule an upcoming live stream, webinar, or talk with a cover image and/or YouTube link.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLiveEvents::route('/'),
            'create' => Pages\CreateLiveEvent::route('/create'),
            'edit' => Pages\EditLiveEvent::route('/{record}/edit'),
        ];
    }
}
