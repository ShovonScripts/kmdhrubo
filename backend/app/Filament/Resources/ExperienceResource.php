<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ExperienceType;
use App\Filament\Resources\ExperienceResource\Pages;
use App\Models\Experience;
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

class ExperienceResource extends Resource
{
    protected static ?string $model = Experience::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Identity';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('profile_id')
                ->label('Profile')
                ->relationship('profile', 'display_name')
                ->required()
                ->default(1),
            TextInput::make('organization')->label('Organization')->required()->maxLength(190),
            TextInput::make('role_title')->label('Role Title')->required()->maxLength(160),
            Select::make('type')
                ->label('Type')
                ->options(collect(ExperienceType::cases())->mapWithKeys(fn (ExperienceType $t): array => [$t->value => ucfirst($t->value)])->all())
                ->default(ExperienceType::Other->value)
                ->required(),
            TextInput::make('location')->label('Location')->maxLength(160),
            DatePicker::make('start_date')->label('Start Date')->required(),
            DatePicker::make('end_date')->label('End Date'),
            Toggle::make('is_current')->label('Current'),
            Textarea::make('description')->label('Description')->rows(3),
            Toggle::make('show_on_timeline')->label('Show on Timeline')->default(true),
            Toggle::make('is_visible')->label('Visible')->default(true),
            TextInput::make('sort_order')->label('Sort Order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('organization')->label('Organization')->searchable()->sortable(),
                TextColumn::make('role_title')->label('Role')->searchable(),
                TextColumn::make('type')->label('Type')->badge(),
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
            'index' => Pages\ListExperiences::route('/'),
            'create' => Pages\CreateExperience::route('/create'),
            'edit' => Pages\EditExperience::route('/{record}/edit'),
        ];
    }
}
