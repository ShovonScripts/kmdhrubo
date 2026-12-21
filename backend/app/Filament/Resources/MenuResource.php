<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Models\Menu;
use App\Models\Page;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    public const SYSTEM_KEYS = ['header', 'footer', 'footer_legal'];

    protected static ?string $model = Menu::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|\UnitEnum|null $navigationGroup = 'Site & Pages';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu Details')
                ->description('Define the menu slot identifier and display name. System menu keys (header, footer, footer_legal) are locked to keep navigation intact.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Menu Name')
                        ->required()
                        ->maxLength(80)
                        ->placeholder('e.g. Header Navigation'),
                    TextInput::make('key')
                        ->label('Menu Key')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Menu $record): bool => $record !== null && in_array($record->key, self::SYSTEM_KEYS, true))
                        ->maxLength(30)
                        ->placeholder('e.g. header, footer')
                        ->helperText(fn (?Menu $record): string => ($record !== null && in_array($record->key, self::SYSTEM_KEYS, true))
                            ? 'System menu key is locked.'
                            : 'Unique slot key exposed at /api/v1/menus/{key}.'),
                ]),

            Section::make('Menu Items')
                ->description('Drag items by the handle to reorder. Saving syncs the live Next.js navbar and footer automatically.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->collapsible()
                        ->addActionLabel('Add Menu Link')
                        ->itemLabel(function (array $state): string {
                            $label = trim((string) ($state['label'] ?? ''));
                            $url = trim((string) ($state['url'] ?? ''));
                            $visible = array_key_exists('is_visible', $state) ? (bool) $state['is_visible'] : true;
                            $suffix = $visible ? '' : ' (Hidden)';

                            if ($label === '') {
                                return 'New Link'.$suffix;
                            }

                            return $url !== '' ? "{$label} → {$url}{$suffix}" : "{$label}{$suffix}";
                        })
                        ->columns(2)
                        ->schema([
                            TextInput::make('label')
                                ->label('Link Label')
                                ->required()
                                ->maxLength(80)
                                ->placeholder('e.g. Blog, Research, Contact'),
                            ToggleButtons::make('type')
                                ->label('Link Type')
                                ->options([
                                    'internal' => 'Internal Route',
                                    'page' => 'CMS Page',
                                    'external' => 'External URL',
                                ])
                                ->inline()
                                ->grouped()
                                ->default('internal')
                                ->live()
                                ->required(),
                            Select::make('page_id')
                                ->label('Select Page')
                                ->relationship('page', 'title')
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function (mixed $state, Set $set): void {
                                    if (is_numeric($state)) {
                                        $page = Page::query()->find((int) $state);
                                        if ($page) {
                                            $set('url', $page->slug === 'home' ? '/' : "/{$page->slug}");
                                        }
                                    }
                                })
                                ->visible(fn (Get $get): bool => $get('type') === 'page')
                                ->required(fn (Get $get): bool => $get('type') === 'page'),
                            TextInput::make('url')
                                ->label(fn (Get $get): string => $get('type') === 'external' ? 'External URL' : 'Path / URL')
                                ->maxLength(2048)
                                ->placeholder(fn (Get $get): string => $get('type') === 'external' ? 'https://example.com' : '/blog')
                                ->helperText(fn (Get $get): string => $get('type') === 'internal'
                                    ? 'Built-in routes: /, /about, /blog, /publications, /talk-shows, /research, /photography, /life-events, /achievements, /contact, /search'
                                    : ($get('type') === 'external' ? 'Include https:// prefix.' : 'Auto-filled from selected CMS page.'))
                                ->required(fn (Get $get): bool => $get('type') !== 'page')
                                ->columnSpan(fn (Get $get): int => $get('type') === 'page' ? 1 : 2),
                            Toggle::make('is_visible')
                                ->label('Visible on Site')
                                ->default(true),
                            Toggle::make('opens_in_new_tab')
                                ->label('Open in New Tab')
                                ->default(false),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Menu Name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('key')
                    ->label('Slot Key')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Links')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (mixed $state): string => ((int) $state).' '.((int) $state === 1 ? 'link' : 'links')),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->tooltip(fn (Menu $record): ?string => $record->updated_at?->format('Y-m-d H:i:s')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Menu $record): bool => in_array($record->key, self::SYSTEM_KEYS, true))
                    ->after(fn () => app(RevalidationClient::class)->revalidate(['menus', 'settings'])),
            ])
            ->emptyStateHeading('No menus yet')
            ->emptyStateDescription('Create a menu slot (header, footer, footer_legal) to manage public navigation links.');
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
