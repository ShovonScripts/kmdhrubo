<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AchievementType;
use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Resources\AchievementResource\Pages;
use App\Models\Achievement;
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

class AchievementResource extends Resource
{
    protected static ?string $model = Achievement::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(220)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
            Select::make('type')
                ->label('Type')
                ->options(collect(AchievementType::cases())->mapWithKeys(fn (AchievementType $t): array => [$t->value => ucfirst($t->value)])->all())
                ->default(AchievementType::Award->value)
                ->required(),
            TextInput::make('issuer')->label('Issuer')->maxLength(190),
            DatePicker::make('achieved_on')->label('Achieved On')->required(),
            Textarea::make('description')->label('Description')->rows(3),
            TextInput::make('url')->label('Verification URL')->url()->maxLength(2048),
            Select::make('category_id')
                ->label('Category')
                ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::Achievement->value))
                ->searchable()
                ->preload(),
            Select::make('status')
                ->label('Status')
                ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                ->default(ContentStatus::Draft->value)
                ->required(),
            DateTimePicker::make('published_at')->label('Published At (UTC)'),
            Toggle::make('show_on_timeline')->label('Show on About Timeline')->default(true),
            Toggle::make('is_featured')->label('Featured'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable()->limit(45),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('issuer')->label('Issuer')->searchable(),
                TextColumn::make('achieved_on')->label('Date')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('show_on_timeline')->label('Timeline')->boolean(),
            ])
            ->defaultSort('achieved_on', 'desc')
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
            'index' => Pages\ListAchievements::route('/'),
            'create' => Pages\CreateAchievement::route('/create'),
            'edit' => Pages\EditAchievement::route('/{record}/edit'),
        ];
    }
}
