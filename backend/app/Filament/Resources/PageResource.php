<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ContentStatus;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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

    protected static string|\UnitEnum|null $navigationGroup = 'Site & Pages';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $sectionOptions = [
            'hero' => 'Hero',
            'featured_posts' => 'Featured Posts',
            'latest_posts' => 'Latest Posts',
            'latest_publications' => 'Latest Publications',
            'featured_talk_shows' => 'Featured Talk Shows',
            'featured_research' => 'Featured Research',
            'featured_photography' => 'Featured Photography',
            'achievements_strip' => 'Achievements Strip',
            'rich_text' => 'Rich Text Block',
        ];

        return $schema->components([
            Section::make('Page Details')
                ->description('Core title, route slug, and publishing status.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)
                        ->maxLength(191)
                        ->helperText(fn (?Page $record): string => $record?->is_system ? 'System page slug is locked.' : 'URL path: /{slug}'),
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published At (UTC)'),
                    Toggle::make('show_in_search')
                        ->label('Show in Search')
                        ->default(true)
                        ->columnSpanFull(),
                ]),

            Section::make('Sections (Homepage / Modular)')
                ->description('Drag to reorder sections, click a header to collapse/expand, and pick your visual Hero template below.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('sections')
                        ->hiddenLabel()
                        ->relationship()
                        ->collapsible()
                        ->collapsed(fn (Get $get, ?Page $record): bool => $record?->slug === 'home' && count($record->sections ?? []) > 1)
                        ->addActionLabel('Add Section')
                        ->orderColumn('sort_order')
                        ->itemLabel(function (array $state) use ($sectionOptions): string {
                            $type = (string) ($state['type'] ?? '');
                            $label = $sectionOptions[$type] ?? ($type !== '' ? ucwords(str_replace('_', ' ', $type)) : 'New Section');
                            $enabled = array_key_exists('is_enabled', $state) ? (bool) $state['is_enabled'] : true;
                            $suffix = $enabled ? '' : ' (Hidden)';

                            if ($type === 'hero' && ! empty($state['hero_preset'])) {
                                $preset = ucwords(str_replace('-', ' ', (string) $state['hero_preset']));

                                return "{$label} — {$preset}{$suffix}";
                            }

                            if (! empty($state['title'])) {
                                return "{$label}: {$state['title']}{$suffix}";
                            }

                            return "{$label}{$suffix}";
                        })
                        ->columns(2)
                        ->schema([
                            Select::make('type')
                                ->label('Section Type')
                                ->options($sectionOptions)
                                ->live()
                                ->required(),
                            Toggle::make('is_enabled')
                                ->label('Visible on Site')
                                ->default(true)
                                ->inline(false),
                            ViewField::make('hero_preset')
                                ->label('Hero Template Preset (Visual Preview & Selection)')
                                ->view('filament.forms.components.hero-preset-picker')
                                ->columnSpanFull()
                                ->default('editorial-glass')
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_headline')
                                ->label('Hero Headline')
                                ->maxLength(160)
                                ->placeholder('KM Dhrubo')
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            Textarea::make('hero_intro')
                                ->label('Hero Intro')
                                ->rows(2)
                                ->maxLength(500)
                                ->placeholder('Short editorial intro shown under your headline.')
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_primary_label')
                                ->label('Primary Button Label')
                                ->maxLength(60)
                                ->placeholder('Read the work')
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_primary_url')
                                ->label('Primary Button URL')
                                ->maxLength(180)
                                ->placeholder('/blog')
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_secondary_label')
                                ->label('Secondary Button Label')
                                ->maxLength(60)
                                ->placeholder('Get in touch')
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('hero_cta_secondary_url')
                                ->label('Secondary Button URL')
                                ->maxLength(180)
                                ->placeholder('/contact')
                                ->visible(fn (Get $get): bool => $get('type') === 'hero'),
                            TextInput::make('eyebrow')
                                ->label('Eyebrow')
                                ->maxLength(80)
                                ->placeholder('e.g. Selected Writing')
                                ->visible(fn (Get $get): bool => $get('type') !== 'hero'),
                            TextInput::make('title')
                                ->label('Section Heading')
                                ->maxLength(160)
                                ->visible(fn (Get $get): bool => $get('type') !== 'hero'),
                            Textarea::make('description')
                                ->label('Description')
                                ->rows(2)
                                ->maxLength(500)
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') !== 'hero'),
                            KeyValue::make('config')
                                ->label('Config (Optional)')
                                ->helperText('e.g. key "limit" with value "3" or "6".')
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') !== 'hero'),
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
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::packHeroSectionConfig($data)),
                ]),

            Section::make('Page Body Content (Optional)')
                ->description('Main rich-text content for standalone pages. Homepage renders primarily from the modular sections above.')
                ->collapsed(fn (?Page $record): bool => $record?->slug === 'home')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('content_json')
                        ->hiddenLabel()
                        ->preset('standard')
                        ->columnSpanFull(),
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
                TextColumn::make('title')->label('Title')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('slug')->label('Slug')->searchable()->badge()->color('gray'),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_system')->label('System')->boolean()->trueColor('primary')->falseColor('gray'),
                TextColumn::make('updated_at')->label('Updated')->since()->tooltip(fn (Page $record): ?string => $record->updated_at?->format('Y-m-d H:i:s')),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('togglePublish')
                    ->label(fn (Page $record): string => $record->status === ContentStatus::Published ? 'Turn Off' : 'Turn On')
                    ->icon(fn (Page $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color(fn (Page $record): string => $record->status === ContentStatus::Published ? 'gray' : 'primary')
                    ->visible(fn (Page $record): bool => ! $record->trashed())
                    ->action(function (Page $record, RevalidationClient $revalidation): void {
                        if ($record->status === ContentStatus::Published) {
                            $record->update(['status' => ContentStatus::Draft]);
                            $msg = "{$record->title} turned off (Draft)";
                        } else {
                            $record->update([
                                'status' => ContentStatus::Published,
                                'published_at' => $record->published_at ?? now(),
                            ]);
                            $msg = "{$record->title} turned on (Published)";
                        }
                        $revalidation->revalidate(['pages', 'settings', 'home', "page:{$record->slug}"]);
                        Notification::make()->title($msg)->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Page $record): bool => (bool) $record->is_system),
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
