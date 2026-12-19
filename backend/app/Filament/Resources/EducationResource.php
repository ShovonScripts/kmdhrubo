<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\EducationResource\Pages;
use App\Models\Education;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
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

class EducationResource extends Resource
{
    protected static ?string $model = Education::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Identity';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('profile_id')
                ->label('Profile')
                ->relationship('profile', 'display_name')
                ->required()
                ->default(1),
            TextInput::make('institution')->label('Institution')->required()->maxLength(190),
            TextInput::make('degree')->label('Degree')->required()->maxLength(160),
            TextInput::make('field_of_study')->label('Field of Study')->maxLength(160),
            TextInput::make('location')->label('Location')->maxLength(160),
            DatePicker::make('start_date')->label('Start Date'),
            DatePicker::make('end_date')->label('End Date'),
            Toggle::make('is_current')->label('Current'),
            Textarea::make('description')->label('Description')->rows(3),
            Toggle::make('is_visible')->label('Visible')->default(true),
            TextInput::make('sort_order')->label('Sort Order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institution')->label('Institution')->searchable()->sortable(),
                TextColumn::make('degree')->label('Degree')->searchable(),
                TextColumn::make('start_date')->label('Start')->date(),
                IconColumn::make('is_visible')->label('Visible')->boolean(),
                TextColumn::make('sort_order')->label('Order')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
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
            'index' => Pages\ListEducation::route('/'),
            'create' => Pages\CreateEducation::route('/create'),
            'edit' => Pages\EditEducation::route('/{record}/edit'),
        ];
    }
}
