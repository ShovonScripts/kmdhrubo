<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\ProfileResource\Pages;
use App\Models\Profile;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Identity';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->schema([
                    TextInput::make('display_name')->label('Display Name')->required()->maxLength(120),
                    TextInput::make('headline')->label('Headline')->maxLength(255),
                    TagsInput::make('designations')->label('Designations'),
                    TextInput::make('location')->label('Location')->maxLength(160),
                    TextInput::make('public_email')->label('Public Email')->email()->maxLength(191),
                ]),
            Section::make('Biography')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Textarea::make('short_bio')->label('Short Bio')->maxLength(600)->rows(3)->columnSpanFull(),
                    TiptapEditor::make('bio_json')->label('Biography')->preset('standard')->columnSpanFull(),
                    TagsInput::make('research_interests')->label('Research Interests'),
                    TagsInput::make('expertise')->label('Expertise'),
                ]),
            Section::make('Media')
                ->schema([
                    Select::make('portrait_media_id')
                        ->label('Portrait')
                        ->relationship('portrait', 'original_name')
                        ->searchable()
                        ->preload(),
                    Select::make('cv_media_id')
                        ->label('CV (PDF)')
                        ->relationship('cv', 'original_name')
                        ->searchable()
                        ->preload(),
                ]),
            Section::make('Social & Academic Links')
                ->schema([
                    Repeater::make('socialLinks')
                        ->relationship()
                        ->schema([
                            TextInput::make('platform')->label('Platform')->required()->maxLength(30),
                            TextInput::make('label')->label('Label')->required()->maxLength(80),
                            TextInput::make('url')->label('URL')->url()->required()->maxLength(2048),
                            Toggle::make('is_academic')->label('Academic Profile'),
                            Toggle::make('is_visible')->label('Visible')->default(true),
                            TextInput::make('sort_order')->label('Order')->numeric()->default(0),
                        ])
                        ->columns(3)
                        ->orderColumn('sort_order'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')->label('Display Name')->searchable(),
                TextColumn::make('headline')->label('Headline'),
                TextColumn::make('location')->label('Location'),
                TextColumn::make('updated_at')->label('Updated')->dateTime(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfiles::route('/'),
            'edit' => Pages\EditProfile::route('/{record}/edit'),
        ];
    }
}
