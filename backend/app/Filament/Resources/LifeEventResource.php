<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\LifeEventResource\Pages;
use App\Models\LifeEvent;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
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

class LifeEventResource extends Resource
{
    protected static ?string $model = LifeEvent::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Life Events';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event Details')
                ->description('Create a dated life event or milestone shown chronologically on /life-events.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Event Title')
                        ->required()
                        ->maxLength(220)
                        ->placeholder('e.g. Launched Independent Investigative Desk in Dhaka')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null)
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191),
                    Select::make('event_type')
                        ->label('Event Type')
                        ->options(LifeEvent::EVENT_TYPES)
                        ->default('milestone')
                        ->required()
                        ->native(false),
                    DatePicker::make('event_date')
                        ->label('Event Date')
                        ->default(today())
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('End Date (Optional)')
                        ->helperText('Fill this if the event spans a period (e.g. a fellowship or trip).'),
                    TextInput::make('location')
                        ->label('Location (Optional)')
                        ->maxLength(160)
                        ->placeholder('e.g. Dhaka, Bangladesh'),
                    TextInput::make('external_url')
                        ->label('External Link (Optional)')
                        ->url()
                        ->maxLength(2048)
                        ->placeholder('https://...'),
                    Textarea::make('summary')
                        ->label('Short Summary (Optional)')
                        ->rows(2)
                        ->maxLength(500)
                        ->placeholder('One- or two-line highlight shown on the timeline card.')
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Full Story / Content (Optional)')
                        ->rows(5)
                        ->placeholder('Write the full story, reflection, or background context for this life event.')
                        ->columnSpanFull(),
                ]),

            Section::make('Media: Images & YouTube Video')
                ->description('Attach a cover image, extra gallery photos, and/or a YouTube video link.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('cover_media_id')
                        ->label('Cover Image (Optional)')
                        ->folder('/life-events')
                        ->helperText('Primary image featured on the timeline card.')
                        ->columnSpanFull(),
                    TextInput::make('youtube_url')
                        ->label('YouTube Video URL (Optional)')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://www.youtube.com/watch?v=... or https://youtu.be/...')
                        ->helperText('Supports standard, youtu.be, embed, and Shorts links. Embedded automatically with a fast facade.')
                        ->columnSpanFull(),
                    Repeater::make('gallery_media_ids')
                        ->label('Additional Gallery Photos (Optional)')
                        ->addActionLabel('Add Gallery Photo')
                        ->reorderableWithDragAndDrop()
                        ->collapsible()
                        ->defaultItems(0)
                        ->columnSpanFull()
                        ->schema([
                            MediaPicker::make('media_id')
                                ->label('Photo')
                                ->folder('/life-events'),
                        ]),
                ]),

            Section::make('Publishing & Display')
                ->description('Leave Published At empty when publishing to use the current time automatically.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Published->value)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published At (UTC)')
                        ->helperText('Auto-set to now if Status is Published and left empty.'),
                    Toggle::make('show_on_timeline')
                        ->label('Show on Life Events Timeline')
                        ->default(true),
                    Toggle::make('is_featured')
                        ->label('Featured Event'),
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
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(40)
                    ->description(fn (LifeEvent $record): string => implode(' · ', array_filter([
                        $record->location,
                        $record->youtube_id ? 'YouTube Video' : null,
                        $record->cover_media_id ? 'Has Cover' : null,
                    ])) ?: 'Life Event'),
                TextColumn::make('event_type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => LifeEvent::EVENT_TYPES[$state] ?? ucfirst($state)),
                TextColumn::make('event_date')
                    ->label('Event Date')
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
                    ->falseColor('gray'),
            ])
            ->defaultSort('event_date', 'desc')
            ->filters([
                SelectFilter::make('event_type')->label('Type')->options(LifeEvent::EVENT_TYPES),
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (LifeEvent $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (LifeEvent $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (LifeEvent $record): bool => ! $record->trashed())
                        ->action(function (LifeEvent $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Life event published';
                            }
                            $revalidation->revalidate(['life-events', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('openYoutube')
                        ->label('Open YouTube')
                        ->icon('heroicon-o-play')
                        ->visible(fn (LifeEvent $record): bool => filled($record->youtube_url))
                        ->url(fn (LifeEvent $record): string => (string) $record->youtube_url, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['life-events', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['life-events', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No life events yet')
            ->emptyStateDescription('Add dated milestones with photos or YouTube videos.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLifeEvents::route('/'),
            'create' => Pages\CreateLifeEvent::route('/create'),
            'edit' => Pages\EditLifeEvent::route('/{record}/edit'),
        ];
    }
}
