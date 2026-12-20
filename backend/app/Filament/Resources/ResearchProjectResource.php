<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\ResearchFileKind;
use App\Enums\ResearchStatus;
use App\Enums\ResearchType;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Forms\Components\TiptapEditor;
use App\Filament\Resources\ResearchProjectResource\Pages;
use App\Models\Category;
use App\Models\ResearchProject;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ResearchProjectResource extends Resource
{
    protected static ?string $model = ResearchProject::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static string|\UnitEnum|null $navigationGroup = 'Content & Publishing';

    protected static ?string $navigationLabel = 'Research';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Research Details')
                ->description('Title, research classification, venue, publication date, DOI, and taxonomy.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(250)
                        ->placeholder('e.g. Algorithmic Curation and Youth Civic Literacy')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null)
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(191)
                        ->helperText('URL path: /research/{slug}'),
                    DatePicker::make('publication_date')
                        ->label('Publication Date')
                        ->default(today()),
                    Select::make('type')
                        ->label('Type')
                        ->options(collect(ResearchType::cases())->mapWithKeys(fn (ResearchType $t): array => [$t->value => ucfirst(str_replace('_', ' ', $t->value))])->all())
                        ->default(ResearchType::Paper->value)
                        ->required(),
                    Select::make('research_status')
                        ->label('Research Status')
                        ->options(collect(ResearchStatus::cases())->mapWithKeys(fn (ResearchStatus $s): array => [$s->value => ucfirst(str_replace('_', ' ', $s->value))])->all())
                        ->default(ResearchStatus::Published->value)
                        ->required(),
                    TextInput::make('venue')
                        ->label('Venue / Journal')
                        ->maxLength(255)
                        ->placeholder('e.g. South Asia Media Review'),
                    TextInput::make('doi')
                        ->label('DOI (Optional)')
                        ->maxLength(255)
                        ->placeholder('10.1000/xyz')
                        ->regex('/^10\.\d{4,9}\/[-._;()\/:A-Za-z0-9]+$/'),
                    TextInput::make('external_url')
                        ->label('External URL (Optional)')
                        ->url()
                        ->maxLength(2048)
                        ->placeholder('https://...')
                        ->columnSpanFull(),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('scope', CategoryScope::Research->value))
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(100)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, Set $set) => $state ? $set('slug', Str::slug($state)) : null),
                            TextInput::make('slug')->required()->maxLength(120),
                        ])
                        ->createOptionUsing(fn (array $data): int => (int) Category::query()->create([
                            'name' => $data['name'],
                            'slug' => $data['slug'],
                            'scope' => CategoryScope::Research->value,
                        ])->getKey()),
                    TagsInput::make('keywords')
                        ->label('Keywords')
                        ->placeholder('Add keyword & press Enter'),
                ]),

            Section::make('Abstract')
                ->description('Full research abstract rendered on the project detail page.')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('abstract_json')
                        ->hiddenLabel()
                        ->preset('basic')
                        ->columnSpanFull(),
                ]),

            Section::make('Authors & Citations')
                ->description('List co-authors and provide APA/MLA and BibTeX citations for readers.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Repeater::make('authors')
                        ->label('Authors')
                        ->addActionLabel('Add Author')
                        ->collapsible()
                        ->defaultItems(0)
                        ->itemLabel(fn (array $state): string => filled($state['name'] ?? null)
                            ? $state['name'].(! empty($state['is_self']) ? ' (Self)' : '')
                            : 'Author')
                        ->schema([
                            TextInput::make('name')->required()->placeholder('Full name'),
                            TextInput::make('affiliation')->placeholder('University / Institute'),
                            TextInput::make('orcid')->placeholder('0000-0000-0000-0000'),
                            Toggle::make('is_self')->label('KM Dhrubo (Self)'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                    Textarea::make('citation_text')
                        ->label('Citation (APA / MLA)')
                        ->rows(3)
                        ->placeholder('Dhrubo, K. M. (2026)...'),
                    Textarea::make('citation_bibtex')
                        ->label('BibTeX')
                        ->rows(3)
                        ->placeholder('@article{dhrubo2026,...}'),
                ]),

            Section::make('Cover Thumbnail (Optional)')
                ->description('Upload a local image or pick from gallery.')
                ->columnSpanFull()
                ->schema([
                    MediaPicker::make('thumbnail_media_id')
                        ->label('Thumbnail Image')
                        ->kind('image')
                        ->folder('research')
                        ->columnSpanFull(),
                ]),

            Section::make('Files & Downloads')
                ->description('Attach PDFs, datasets, slides, or appendices. Drag to reorder.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('files')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->collapsible()
                        ->defaultItems(0)
                        ->addActionLabel('Attach File')
                        ->itemLabel(fn (array $state): string => filled($state['label'] ?? null)
                            ? $state['label'].' ('.strtoupper((string) ($state['file_kind'] ?? 'file')).')'
                            : 'Attachment')
                        ->schema([
                            MediaPicker::make('media_id')
                                ->label('File (PDF / Dataset / Image)')
                                ->kind('')
                                ->folder('research')
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('label')
                                ->label('Display Label')
                                ->required()
                                ->maxLength(160)
                                ->placeholder('e.g. Full Working Paper (PDF)'),
                            Select::make('file_kind')
                                ->label('File Kind')
                                ->options(collect(ResearchFileKind::cases())->mapWithKeys(fn (ResearchFileKind $k): array => [$k->value => strtoupper($k->value)])->all())
                                ->default(ResearchFileKind::Pdf->value)
                                ->required(),
                            Toggle::make('is_public')
                                ->label('Public Download')
                                ->default(true)
                                ->inline(false),
                        ])
                        ->columns(3),
                ]),

            Section::make('Publishing & Placement')
                ->description('Leave Published At empty when publishing to use the current time automatically.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Published At (UTC)')
                        ->helperText('Auto-set to now if Status is Published and left empty.'),
                    Toggle::make('is_featured')
                        ->label('Featured Research')
                        ->helperText('Highlight on homepage and featured lists.'),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['category', 'thumbnail'])->withCount('files'))
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(34)
                    ->description(fn (ResearchProject $record): string => Str::limit(implode(' · ', array_filter([
                        $record->venue,
                        $record->category?->name,
                    ])) ?: 'Research Project', 38)),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (ResearchType|string $state): string => ucfirst(str_replace('_', ' ', $state instanceof ResearchType ? $state->value : $state))),
                TextColumn::make('research_status')
                    ->label('Stage')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (ResearchStatus|string $state): string => ucfirst(str_replace('_', ' ', $state instanceof ResearchStatus ? $state->value : $state))),
                TextColumn::make('publication_date')
                    ->label('Date')
                    ->date('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('files_count')
                    ->label('Files')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ContentStatus|string $state): string => ucfirst($state instanceof ContentStatus ? $state->value : $state)),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->trueColor('primary')
                    ->falseColor('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('publication_date', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(ResearchType::cases())->mapWithKeys(fn (ResearchType $t): array => [$t->value => ucfirst(str_replace('_', ' ', $t->value))])->all()),
                SelectFilter::make('research_status')
                    ->label('Stage')
                    ->options(collect(ResearchStatus::cases())->mapWithKeys(fn (ResearchStatus $s): array => [$s->value => ucfirst(str_replace('_', ' ', $s->value))])->all()),
                SelectFilter::make('status')
                    ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all()),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('togglePublish')
                        ->label(fn (ResearchProject $record): string => $record->status === ContentStatus::Published ? 'Unpublish' : 'Publish')
                        ->icon(fn (ResearchProject $record): string => $record->status === ContentStatus::Published ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-check-circle')
                        ->visible(fn (ResearchProject $record): bool => ! $record->trashed())
                        ->action(function (ResearchProject $record, RevalidationClient $revalidation): void {
                            if ($record->status === ContentStatus::Published) {
                                $record->update(['status' => ContentStatus::Draft]);
                                $msg = 'Moved to Draft';
                            } else {
                                $record->update([
                                    'status' => ContentStatus::Published,
                                    'published_at' => $record->published_at ?? now(),
                                ]);
                                $msg = 'Research project published';
                            }
                            $revalidation->revalidate(['research', 'home']);
                            Notification::make()->title($msg)->success()->send();
                        }),
                    Action::make('viewLive')
                        ->label('View Live')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (ResearchProject $record): bool => ! $record->trashed() && $record->status === ContentStatus::Published)
                        ->url(fn (ResearchProject $record): string => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/research/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['research', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['research', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No research items yet')
            ->emptyStateDescription('Add papers, working reports, datasets, or ongoing projects with downloadable attachments.');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListResearchProjects::route('/'),
            'create' => Pages\CreateResearchProject::route('/create'),
            'edit' => Pages\EditResearchProject::route('/{record}/edit'),
        ];
    }
}
