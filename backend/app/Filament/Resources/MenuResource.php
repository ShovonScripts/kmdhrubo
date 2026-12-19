<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Models\Menu;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|\UnitEnum|null $navigationGroup = 'Site Structure';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')->label('Key')->required()->unique(ignoreRecord: true)->maxLength(30),
            TextInput::make('name')->label('Name')->required()->maxLength(80),
            Repeater::make('items')
                ->relationship()
                ->schema([
                    TextInput::make('label')->label('Label')->required()->maxLength(80),
                    Select::make('type')
                        ->label('Type')
                        ->options(['internal' => 'Internal', 'external' => 'External', 'page' => 'Page'])
                        ->default('internal')
                        ->required(),
                    TextInput::make('url')->label('URL / Path')->maxLength(2048),
                    Toggle::make('opens_in_new_tab')->label('New Tab'),
                    Toggle::make('is_visible')->label('Visible')->default(true),
                    TextInput::make('sort_order')->label('Order')->numeric()->default(0),
                ])
                ->columns(3)
                ->orderColumn('sort_order')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Key')->searchable(),
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('items_count')->counts('items')->label('Items'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}
