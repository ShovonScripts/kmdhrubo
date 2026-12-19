<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\AlbumResource\Pages;
use App\Models\Album;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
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
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(200)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
            Textarea::make('description')->label('Description')->rows(3),
            MediaPicker::make('cover_media_id')
                ->label('Cover Image')
                ->kind('image')
                ->folder('albums')
                ->columnSpanFull(),
            Select::make('category_id')
                ->label('Category')
                ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::Photo->value))
                ->searchable()
                ->preload(),
            DatePicker::make('event_date')->label('Event Date'),
            TextInput::make('location_name')->label('Location')->maxLength(160),
            Select::make('status')
                ->label('Status')
                ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                ->default(ContentStatus::Draft->value)
                ->required(),
            DateTimePicker::make('published_at')->label('Published At (UTC)'),
            Toggle::make('is_featured')->label('Featured'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable(),
                TextColumn::make('event_date')->label('Date')->date()->sortable(),
                TextColumn::make('photos_count')->counts('photos')->label('Photos'),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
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
            'index' => Pages\ListAlbums::route('/'),
            'create' => Pages\CreateAlbum::route('/create'),
            'edit' => Pages\EditAlbum::route('/{record}/edit'),
        ];
    }
}
