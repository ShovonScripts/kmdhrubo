<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';

    protected static string|\UnitEnum|null $navigationGroup = 'Media & Taxonomy';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        $scopeOptions = collect(CategoryScope::cases())
            ->mapWithKeys(fn (CategoryScope $s): array => [$s->value => ucfirst(str_replace('_', ' ', $s->value))])
            ->all();

        return $schema->components([
            Section::make('Category Details')
                ->description('Organize articles, talk shows, publications, research, photos, and achievements by scope.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('scope')
                        ->label('Content Scope')
                        ->options($scopeOptions)
                        ->default(CategoryScope::Post->value)
                        ->inline()
                        ->grouped()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('parent_id', null))
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('e.g. Journalism, Documentary')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(191)
                        ->placeholder('journalism')
                        ->rule(function (Get $get, ?Category $record) {
                            return function (string $attribute, mixed $value, callable $fail) use ($get, $record): void {
                                $scope = $get('scope') instanceof CategoryScope ? $get('scope')->value : (string) $get('scope');
                                $slug = trim((string) $value);
                                $exists = Category::query()
                                    ->withTrashed()
                                    ->where('scope', $scope)
                                    ->where('slug', $slug)
                                    ->when($record !== null, fn ($q) => $q->where('id', '!=', $record->id))
                                    ->exists();
                                if ($exists) {
                                    $fail('A category with this slug already exists in the selected scope.');
                                }
                            };
                        }),
                    Select::make('parent_id')
                        ->label('Parent Category (Optional)')
                        ->relationship(
                            name: 'parent',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn (Builder $query, Get $get, ?Category $record): Builder => $query
                                ->where('scope', $get('scope') instanceof CategoryScope ? $get('scope')->value : (string) ($get('scope') ?: CategoryScope::Post->value))
                                ->when($record !== null, fn (Builder $q) => $q->where('id', '!=', $record->id)),
                        )
                        ->searchable()
                        ->preload()
                        ->placeholder('None (top-level category)')
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Description (Optional)')
                        ->rows(3)
                        ->maxLength(500)
                        ->placeholder('Short summary shown on the category archive page.')
                        ->columnSpanFull(),
                ]),

            Section::make('Display & Ordering')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('icon_key')
                        ->label('Icon Key (Optional)')
                        ->maxLength(40)
                        ->placeholder('e.g. newspaper, camera'),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lower numbers appear first.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('parent'))
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Category $record): ?string => $record->slug),
                TextColumn::make('scope')
                    ->label('Scope')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (CategoryScope|string $state): string => ucfirst(str_replace('_', ' ', $state instanceof CategoryScope ? $state->value : $state))),
                TextColumn::make('parent.name')
                    ->label('Parent')
                    ->placeholder('—'),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('scope')
                    ->options(collect(CategoryScope::cases())->mapWithKeys(fn (CategoryScope $s): array => [$s->value => ucfirst(str_replace('_', ' ', $s->value))])->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->after(fn () => app(RevalidationClient::class)->revalidate(['categories', 'posts', 'home'])),
                RestoreAction::make()
                    ->after(fn () => app(RevalidationClient::class)->revalidate(['categories', 'posts', 'home'])),
            ])
            ->emptyStateHeading('No categories yet')
            ->emptyStateDescription('Create categories to group content across Articles, Talk Shows, Research, Photos, and Achievements.');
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
