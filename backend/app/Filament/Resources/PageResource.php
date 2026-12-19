<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ContentStatus;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document';

    protected static string|\UnitEnum|null $navigationGroup = 'Site Structure';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)
                        ->maxLength(191),
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')->label('Published At (UTC)'),
                    Toggle::make('show_in_search')->label('Show in Search')->default(true)->columnSpanFull(),
                ]),
            Section::make('Page Content')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('content_json')
                        ->hiddenLabel()
                        ->preset('standard')
                        ->columnSpanFull(),
                ]),
            Section::make('Sections (Homepage / Modular)')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('sections')
                        ->relationship()
                        ->schema([
                            Select::make('type')
                                ->label('Section Type')
                                ->options([
                                    'hero' => 'Hero',
                                    'featured_posts' => 'Featured Posts',
                                    'latest_posts' => 'Latest Posts',
                                    'latest_publications' => 'Latest Publications',
                                    'featured_talk_shows' => 'Featured Talk Shows',
                                    'featured_research' => 'Featured Research',
                                    'featured_photography' => 'Featured Photography',
                                    'achievements_strip' => 'Achievements Strip',
                                    'rich_text' => 'Rich Text Block',
                                ])
                                ->live()
                                ->required(),
                            ViewField::make('hero_preset')
                                ->label('Hero Template Preset (Visual Preview & Selection)')
                                ->view('filament.forms.components.hero-preset-picker')
                                ->columnSpanFull()
                                ->default('editorial-glass')
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_headline')
                                ->label('Hero Headline')
                                ->maxLength(160)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            Textarea::make('hero_intro')
                                ->label('Hero Intro')
                                ->rows(2)
                                ->maxLength(500)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_primary_label')
                                ->label('Primary Button Label')
                                ->maxLength(60)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_primary_url')
                                ->label('Primary Button URL')
                                ->maxLength(180)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_secondary_label')
                                ->label('Secondary Button Label')
                                ->maxLength(60)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_secondary_url')
                                ->label('Secondary Button URL')
                                ->maxLength(180)
                                ->visible(fn (callable $get): bool => $get('type') === 'hero'),
                            TextInput::make('eyebrow')->label('Eyebrow')->maxLength(80),
                            TextInput::make('title')->label('Title')->maxLength(160),
                            Textarea::make('description')->label('Description')->maxLength(500),
                            KeyValue::make('config')
                                ->label('Config')
                                ->visible(fn (callable $get): bool => $get('type') !== 'hero'),
                            Toggle::make('is_enabled')->label('Enabled')->default(true),
                            TextInput::make('sort_order')->label('Order')->numeric()->default(0),
                        ])
                        ->mutateRelationshipDataBeforeFillUsing(function (array $data): array {
                            $config = is_array($data['config'] ?? null) ? $data['config'] : [];

                            if (($data['type'] ?? null) === 'hero') {
                                $data['hero_preset'] = $config['preset'] ?? 'editorial-glass';
                                $data['hero_headline'] = $config['headline'] ?? 'KM Dhrubo';
                                $data['hero_intro'] = $config['intro'] ?? '';
                                $data['hero_cta_primary_label'] = $config['cta_primary']['label'] ?? 'Read the work';
                                $data['hero_cta_primary_url'] = $config['cta_primary']['url'] ?? '/blog';
                                $data['hero_cta_secondary_label'] = $config['cta_secondary']['label'] ?? 'Get in touch';
                                $data['hero_cta_secondary_url'] = $config['cta_secondary']['url'] ?? '/contact';
                            }

                            return $data;
                        })
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::packHeroSectionConfig($data))
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::packHeroSectionConfig($data))
                        ->orderColumn('sort_order'),
                ]),
        ]);
    }

    /**
     * Pack virtual hero_* fields into the JSON config column before persisting.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function packHeroSectionConfig(array $data): array
    {
        if (($data['type'] ?? null) === 'hero') {
            $config = is_array($data['config'] ?? null) ? $data['config'] : [];
            $config['preset'] = (string) ($data['hero_preset'] ?? $config['preset'] ?? 'editorial-glass');
            $config['headline'] = (string) ($data['hero_headline'] ?? $config['headline'] ?? 'KM Dhrubo');
            $config['intro'] = (string) ($data['hero_intro'] ?? $config['intro'] ?? '');
            $config['cta_primary'] = [
                'label' => (string) ($data['hero_cta_primary_label'] ?? 'Read the work'),
                'url' => (string) ($data['hero_cta_primary_url'] ?? '/blog'),
            ];
            $config['cta_secondary'] = [
                'label' => (string) ($data['hero_cta_secondary_label'] ?? 'Get in touch'),
                'url' => (string) ($data['hero_cta_secondary_url'] ?? '/contact'),
            ];
            $data['config'] = $config;
        }

        unset(
            $data['hero_preset'],
            $data['hero_headline'],
            $data['hero_intro'],
            $data['hero_cta_primary_label'],
            $data['hero_cta_primary_url'],
            $data['hero_cta_secondary_label'],
            $data['hero_cta_secondary_url'],
        );

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug')->searchable(),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_system')->label('System')->boolean(),
                TextColumn::make('updated_at')->label('Updated')->dateTime(),
            ])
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
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
