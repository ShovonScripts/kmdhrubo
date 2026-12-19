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
use App\Models\ResearchProject;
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
            Section::make('Research Item')
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(250)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, callable $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true)->maxLength(191),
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
                    TextInput::make('venue')->label('Venue / Journal')->maxLength(255),
                    DatePicker::make('publication_date')->label('Publication Date'),
                    TextInput::make('doi')->label('DOI (e.g. 10.1000/xyz)')->maxLength(255)->regex('/^10\.\d{4,9}\/[-._;()\/:A-Za-z0-9]+$/'),
                    TextInput::make('external_url')->label('External URL')->url()->maxLength(2048),
                    Select::make('category_id')
                        ->label('Category')
                        ->relationship('category', 'name', fn (Builder $q): Builder => $q->where('scope', CategoryScope::Research->value))
                        ->searchable()
                        ->preload(),
                    TagsInput::make('keywords')->label('Keywords'),
                ]),
            Section::make('Authors & Citations')
                ->schema([
                    Repeater::make('authors')
                        ->label('Authors')
                        ->schema([
                            TextInput::make('name')->required(),
                            TextInput::make('affiliation'),
                            TextInput::make('orcid'),
                            Toggle::make('is_self')->label('KM Dhrubo'),
                        ])
                        ->columns(4),
                    Textarea::make('citation_text')->label('Citation (APA/MLA)')->rows(3),
                    Textarea::make('citation_bibtex')->label('BibTeX')->rows(4),
                ]),
            Section::make('Abstract')
                ->columnSpanFull()
                ->schema([
                    TiptapEditor::make('abstract_json')->hiddenLabel()->preset('basic')->columnSpanFull(),
                ]),
            Section::make('Files')
                ->schema([
                    Repeater::make('files')
                        ->relationship()
                        ->schema([
                            MediaPicker::make('media_id')
                                ->label('File')
                                ->kind('')
                                ->folder('research')
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('label')->label('Label')->required()->maxLength(160),
                            Select::make('file_kind')
                                ->label('Kind')
                                ->options(collect(ResearchFileKind::cases())->mapWithKeys(fn (ResearchFileKind $k): array => [$k->value => strtoupper($k->value)])->all())
                                ->default(ResearchFileKind::Pdf->value)
                                ->required(),
                            Toggle::make('is_public')->label('Public')->default(true),
                            TextInput::make('sort_order')->label('Order')->numeric()->default(0),
                        ])
                        ->columns(3)
                        ->orderColumn('sort_order'),
                ]),
            Section::make('Publishing')
                ->schema([
                    Select::make('status')
                        ->label('Status')
                        ->options(collect(ContentStatus::cases())->mapWithKeys(fn (ContentStatus $s): array => [$s->value => ucfirst($s->value)])->all())
                        ->default(ContentStatus::Draft->value)
                        ->required(),
                    DateTimePicker::make('published_at')->label('Published At (UTC)'),
                    Toggle::make('is_featured')->label('Featured'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->searchable()->limit(45),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('research_status')->label('Research Status')->badge(),
                TextColumn::make('publication_date')->label('Date')->date()->sortable(),
                TextColumn::make('status')->label('Status')->badge(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->defaultSort('publication_date', 'desc')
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
            'index' => Pages\ListResearchProjects::route('/'),
            'create' => Pages\CreateResearchProject::route('/create'),
            'edit' => Pages\EditResearchProject::route('/{record}/edit'),
        ];
    }
}
