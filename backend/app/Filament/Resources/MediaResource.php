<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\MediaKind;
use App\Filament\Resources\MediaResource\Pages;
use App\Models\Media;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|\UnitEnum|null $navigationGroup = 'Media & Structure';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Media Library';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Title')->maxLength(200),
            TextInput::make('alt_text')->label('Alt Text')->maxLength(255),
            TextInput::make('caption')->label('Caption')->maxLength(300),
            TextInput::make('credit')->label('Credit')->maxLength(160),
            TextInput::make('folder')->label('Folder')->default('/')->maxLength(120),
            Toggle::make('is_monochrome_mark')->label('Monochrome Mark (invert in dark mode)'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('Preview')
                    ->disk(fn (Media $record): string => $record->disk)
                    ->square(),
                TextColumn::make('original_name')->label('File Name')->searchable()->sortable(),
                TextColumn::make('kind')->label('Kind')->badge(),
                TextColumn::make('folder')->label('Folder')->searchable(),
                TextColumn::make('processing_status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Uploaded')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->options(collect(MediaKind::cases())->mapWithKeys(fn (MediaKind $k): array => [$k->value => ucfirst($k->value)])->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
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
            'index' => Pages\ListMedia::route('/'),
            'edit' => Pages\EditMedia::route('/{record}/edit'),
        ];
    }
}
