<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\ProfileResource\Pages;
use App\Models\Profile;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Bio';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->description('Core identity details displayed across the About page, homepage, and structured SEO data.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('display_name')
                        ->label('Display Name')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('e.g. KM Dhrubo'),
                    TextInput::make('location')
                        ->label('Location')
                        ->maxLength(160)
                        ->placeholder('e.g. Dhaka, Bangladesh | London, UK')
                        ->helperText('Separate multiple locations with | to rotate automatically every 5 seconds on the homepage hero.'),
                    TextInput::make('public_email')
                        ->label('Public Email')
                        ->email()
                        ->maxLength(191)
                        ->placeholder('e.g. hello@kmdhrubo.com'),
                    TextInput::make('headline')
                        ->label('Headline')
                        ->maxLength(255)
                        ->placeholder('e.g. Journalist, Researcher, Author & Documentary Photographer')
                        ->columnSpanFull(),
                    TagsInput::make('designations')
                        ->label('Designations')
                        ->placeholder('Add role & press Enter')
                        ->helperText('Shown as pills on the About page and used in Person schema jobTitle.')
                        ->columnSpanFull(),
                ]),

            Section::make('Biography')
                ->description('Short summary for previews and full biography shown on the About page.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Textarea::make('short_bio')
                        ->label('Short Bio')
                        ->maxLength(600)
                        ->rows(3)
                        ->placeholder('A concise 1–2 sentence introduction...')
                        ->helperText('Maximum 600 characters — used for SEO descriptions and summary intros.')
                        ->columnSpanFull(),
                    TiptapEditor::make('bio_json')
                        ->label('Full Biography')
                        ->preset('standard')
                        ->columnSpanFull(),
                    TagsInput::make('research_interests')
                        ->label('Research Interests')
                        ->placeholder('Add interest & press Enter'),
                    TagsInput::make('expertise')
                        ->label('Expertise')
                        ->placeholder('Add area & press Enter'),
                ]),

            Section::make('Media')
                ->description('Upload or select your portrait photo and downloadable CV (PDF).')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('portrait_media_id')
                        ->label('Portrait')
                        ->kind('image')
                        ->folder('profile'),
                    MediaPicker::make('cv_media_id')
                        ->label('CV (PDF)')
                        ->kind('document')
                        ->folder('profile'),
                ]),

            Section::make('Social & Academic Links')
                ->description('Drag rows to reorder. Visible links appear on the About page and site footer.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('socialLinks')
                        ->hiddenLabel()
                        ->relationship()
                        ->defaultItems(0)
                        ->orderColumn('sort_order')
                        ->reorderableWithDragAndDrop(true)
                        ->collapsible()
                        ->collapsed()
                        ->addActionLabel('Add Social or Academic Link')
                        ->itemLabel(function (array $state): string {
                            $label = trim((string) ($state['label'] ?? ''));
                            $platform = trim((string) ($state['platform'] ?? ''));

                            if ($label === '' && $platform === '') {
                                return 'New Link';
                            }

                            $title = $label !== '' ? $label : $platform;
                            if ($label !== '' && $platform !== '') {
                                $title .= " · {$platform}";
                            }
                            if (! empty($state['is_academic'])) {
                                $title .= ' (Academic)';
                            }
                            if (array_key_exists('is_visible', $state) && ! $state['is_visible']) {
                                $title .= ' — Hidden';
                            }

                            return $title;
                        })
                        ->columns(4)
                        ->schema([
                            TextInput::make('platform')
                                ->label('Platform')
                                ->required()
                                ->maxLength(30)
                                ->placeholder('e.g. linkedin, x')
                                ->datalist([
                                    'x',
                                    'linkedin',
                                    'facebook',
                                    'instagram',
                                    'youtube',
                                    'github',
                                    'google_scholar',
                                    'orcid',
                                    'researchgate',
                                    'academia',
                                    'substack',
                                    'website',
                                ])
                                ->live(onBlur: true),
                            TextInput::make('label')
                                ->label('Label')
                                ->required()
                                ->maxLength(80)
                                ->placeholder('e.g. LinkedIn')
                                ->live(onBlur: true),
                            TextInput::make('url')
                                ->label('URL')
                                ->url()
                                ->required()
                                ->maxLength(2048)
                                ->placeholder('https://...')
                                ->columnSpan(2),
                            Toggle::make('is_academic')
                                ->label('Academic Profile')
                                ->live()
                                ->columnSpan(2),
                            Toggle::make('is_visible')
                                ->label('Visible on Site')
                                ->default(true)
                                ->live()
                                ->columnSpan(2),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label('Display Name')
                    ->searchable()
                    ->weight('semibold')
                    ->description(fn (Profile $record): ?string => $record->public_email),
                TextColumn::make('headline')
                    ->label('Headline')
                    ->limit(55)
                    ->tooltip(fn (Profile $record): ?string => $record->headline)
                    ->placeholder('—'),
                TextColumn::make('location')
                    ->label('Location')
                    ->placeholder('—'),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->dateTimeTooltip()
                    ->color('gray'),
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
