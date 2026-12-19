<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Filament\Resources\PublicationResource\Pages;
use App\Models\Publication;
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

class PublicationResource extends Resource
{
    protected static ?string $model = Publication::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('headline')
                ->label('Headline')
                ->required()
                ->maxLength(250)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
            Select::make('media_organization_id')
                ->label('Media Outlet')
                ->relationship('mediaOrganization', 'name')
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(160),
                    TextInput::make('slug')->required()->maxLength(191),
                    TextInput::make('website_url')->url()->maxLength(2048),
                ])
                ->searchable()
                ->preload()
                ->required(),
            DatePicker::make('published_on')->label('Published On')->required(),
            TextInput::make('original_url')->label('Original URL')->url()->required()->maxLength(2048),
            Textarea::make('description')->label('Short Excerpt (≤ 300 chars)')->maxLength(300)->rows(3),
            Select::make('category_id')
                ->label('Category')
                ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::Publication->value))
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
                TextColumn::make('headline')->label('Headline')->searchable()->limit(45),
                TextColumn::make('mediaOrganization.name')->label('Outlet')->searchable(),
                TextColumn::make('published_on')->label('Date')->date()->sortable(),
                TextColumn::make('link_status')->label('Link')->badge(),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->defaultSort('published_on', 'desc')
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
            'index' => Pages\ListPublications::route('/'),
            'create' => Pages\CreatePublication::route('/create'),
            'edit' => Pages\EditPublication::route('/{record}/edit'),
        ];
    }
}
