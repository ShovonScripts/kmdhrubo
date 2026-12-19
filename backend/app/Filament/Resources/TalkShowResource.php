<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\TalkShowMode;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\TalkShowResource\Pages;
use App\Models\TalkShow;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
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
            Section::make('Talk Show')
                ->schema([
                    TextInput::make('headline')
                        ->label('Headline')
                        ->required()
                        ->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('subheadline')->label('Subheadline')->maxLength(255),
                    TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
                    TextInput::make('program_name')->label('Program Name')->maxLength(160),
                    DatePicker::make('show_date')->label('Show Date')->required(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::TalkShow->value))
                        ->searchable()
                        ->preload(),
                ]),
            Section::make('Mode & Media')
                ->schema([
                    Select::make('mode')
                        ->label('Mode')
                        ->options([
                            TalkShowMode::Embed->value => 'Embed (YouTube)',
                            TalkShowMode::External->value => 'External Link',
                        ])
                        ->default(TalkShowMode::Embed->value)
                        ->live()
                        ->required(),
                    TextInput::make('youtube_url')
                        ->label('YouTube URL')
                        ->url()
                        ->maxLength(500)
                        ->visible(fn ($get): bool => $get('mode') === TalkShowMode::Embed->value),
                    TextInput::make('external_url')
                        ->label('External URL')
                        ->url()
                        ->maxLength(2048)
                        ->visible(fn ($get): bool => $get('mode') === TalkShowMode::External->value),
                    TextInput::make('external_source_name')
                        ->label('External Source Name')
                        ->maxLength(160)
                        ->visible(fn ($get): bool => $get('mode') === TalkShowMode::External->value),
                    MediaPicker::make('thumbnail_media_id')
                        ->label('Thumbnail')
                        ->kind('image')
                        ->folder('talk-shows')
                        ->columnSpanFull(),
                ]),
            Section::make('Description')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('description_json')->hiddenLabel()->preset('basic')->columnSpanFull(),
                ]),
            Section::make('Participants')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('guests')->label('Guests')->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('title'),
                        TextInput::make('organization'),
                    ])->columns(3),
                    Repeater::make('hosts')->label('Hosts')->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('title'),
                        TextInput::make('organization'),
                    ])->columns(3),
                ]),
            Section::make('Publishing')
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')->label('Published At (UTC)'),
                    Toggle::make('is_featured')->label('Featured'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('headline')->label('Headline')->searchable()->limit(45),
                TextColumn::make('mode')->label('Mode')->badge(),
                TextColumn::make('show_date')->label('Date')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->defaultSort('show_date', 'desc')
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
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
