<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\PhotoResource\Pages;
use App\Models\Photo;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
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

class PhotoResource extends Resource
{
    protected static ?string $model = Photo::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-camera';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('album_id')->label('Album')->relationship('album', 'title')->searchable()->preload(),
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
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
            TextInput::make('alt_text')->label('Alt Text')->required()->maxLength(255),
            TextInput::make('caption')->label('Caption')->maxLength(500),
            Textarea::make('description')->label('Description')->rows(3),
            TextInput::make('location_name')->label('Location Name')->maxLength(160),
            TextInput::make('latitude')->label('Latitude')->numeric(),
            TextInput::make('longitude')->label('Longitude')->numeric(),
            Toggle::make('show_exact_location')->label('Expose Exact GPS Publicly')->default(false),
            DateTimePicker::make('taken_at')->label('Taken At'),
            KeyValue::make('exif')->label('EXIF Metadata'),
            TextInput::make('credit')->label('Credit')->maxLength(160),
            Select::make('category_id')
                ->label('Category')
                ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::Photo->value))
                ->searchable()
                ->preload(),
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
                TextColumn::make('title')->label('Title')->searchable()->limit(40),
                TextColumn::make('album.title')->label('Album')->searchable(),
                TextColumn::make('taken_at')->label('Taken')->date()->sortable(),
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
            'index' => Pages\ListPhotos::route('/'),
            'create' => Pages\CreatePhoto::route('/create'),
            'edit' => Pages\EditPhoto::route('/{record}/edit'),
        ];
    }
}
