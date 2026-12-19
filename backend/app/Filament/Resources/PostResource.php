<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\Content\DuplicatePost;
use App\Actions\Content\PublishContent;
use App\Actions\Content\ScheduleContent;
use App\Actions\Content\UnpublishContent;
use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?string $navigationLabel = 'Articles';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Article')
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('subtitle')->label('Subtitle')->maxLength(255),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191),
                    Textarea::make('excerpt')->label('Excerpt')->maxLength(500)->rows(3),
                ]),
            Section::make('Taxonomy & Media')
                ->schema([
                    Select::make('categories')
                        ->label('Categories')
                        ->relationship(
                            'categories',
                            'name',
                            fn (Builder $query): Builder => $query->where('scope', CategoryScope::Post->value)
                        )
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    Select::make('tags')
                        ->label('Tags')
                        ->relationship('tags', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    MediaPicker::make('featured_media_id')
                        ->label('Featured Image')
                        ->kind('image')
                        ->folder('posts')
                        ->altTarget('featured_image_alt')
                        ->captionTarget('featured_image_caption')
                        ->creditTarget('featured_image_credit')
                        ->columnSpanFull(),
                    TextInput::make('featured_image_alt')->label('Featured Image Alt')->maxLength(255),
                    TextInput::make('featured_image_caption')->label('Featured Image Caption')->maxLength(300),
                    TextInput::make('featured_image_credit')->label('Featured Image Credit')->maxLength(160),
                ]),
            Section::make('Body')
                ->description('Type "/" for quick blocks, use Ctrl+F to find & replace, or toggle Outline / Zen Mode.')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('content_json')
                        ->hiddenLabel()
                        ->preset('full')
                        ->columnSpanFull(),
                ]),
            Section::make('Publishing & Options')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('reading_time_minutes')->label('Reading Time (min)')->numeric()->default(1),
                    Toggle::make('reading_time_is_manual')->label('Manual Reading Time Override'),
                    Toggle::make('is_featured')->label('Featured'),
                    Toggle::make('show_toc')->label('Show Table of Contents'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable()->sortable()->limit(50),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('published_at')->label('Published')->dateTime()->sortable(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                TextColumn::make('word_count')->label('Words')->numeric()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (Post $record): bool => (bool) Auth::user()?->can('publish', $record) && $record->status !== ContentStatus::Published)
                    ->action(function (Post $record, PublishContent $publishContent): void {
                        $publishContent->handle($record, Auth::user());
                        Notification::make()->title('Article published')->success()->send();
                    }),
                Action::make('schedule')
                    ->label('Schedule')
                    ->icon('heroicon-o-clock')
                    ->visible(fn (Post $record): bool => (bool) Auth::user()?->can('publish', $record) && $record->status !== ContentStatus::Published)
                    ->schema([
                        DateTimePicker::make('published_at')->label('Publish At (UTC)')->required()->after('now'),
                    ])
                    ->action(function (Post $record, array $data, ScheduleContent $scheduleContent): void {
                        $scheduleContent->handle($record, Carbon::parse((string) $data['published_at']));
                        Notification::make()->title('Article scheduled')->success()->send();
                    }),
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (Post $record): bool => (bool) Auth::user()?->can('publish', $record) && $record->status === ContentStatus::Published)
                    ->action(function (Post $record, UnpublishContent $unpublishContent): void {
                        $unpublishContent->handle($record);
                        Notification::make()->title('Moved to draft')->success()->send();
                    }),
                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->action(function (Post $record, DuplicatePost $duplicatePost): void {
                        $duplicatePost->handle($record, Auth::user());
                        Notification::make()->title('Article duplicated')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
