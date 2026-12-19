<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\EducationResource\Pages;
use App\Models\Education;
use App\Models\Profile;
use App\Services\Frontend\RevalidationClient;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EducationResource extends Resource
{
    protected static ?string $model = Education::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Bio';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Education Details')
                ->description('Institution, degree, field of study, and academic highlights shown on your About page.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('institution')
                        ->label('Institution')
                        ->required()
                        ->maxLength(190)
                        ->placeholder('e.g. University of Dhaka'),
                    TextInput::make('degree')
                        ->label('Degree / Program')
                        ->required()
                        ->maxLength(160)
                        ->placeholder('e.g. Master of Social Sciences'),
                    TextInput::make('field_of_study')
                        ->label('Field of Study')
                        ->maxLength(160)
                        ->placeholder('e.g. Mass Communication & Journalism'),
                    TextInput::make('location')
                        ->label('Location')
                        ->maxLength(160)
                        ->placeholder('e.g. Dhaka, Bangladesh'),
                    Textarea::make('description')
                        ->label('Description (Optional)')
                        ->rows(3)
                        ->maxLength(2000)
                        ->placeholder('Thesis topic, honors, scholarships, or notable coursework...')
                        ->columnSpanFull(),
                ]),

            Section::make('Timeline')
                ->description('Study dates displayed chronologically on the About page.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('start_date')
                        ->label('Start Date')
                        ->native(false)
                        ->displayFormat('M j, Y')
                        ->placeholder('Select start date')
                        ->live(),
                    DatePicker::make('end_date')
                        ->label('End Date')
                        ->native(false)
                        ->displayFormat('M j, Y')
                        ->placeholder('Select end date')
                        ->hidden(fn (Get $get): bool => (bool) $get('is_current'))
                        ->rule(function (Get $get) {
                            return function (string $attribute, mixed $value, callable $fail) use ($get): void {
                                $start = $get('start_date');
                                if (blank($start) || blank($value)) {
                                    return;
                                }
                                if (Carbon::parse((string) $value)->lt(Carbon::parse((string) $start))) {
                                    $fail('End date must be on or after the start date.');
                                }
                            };
                        }),
                    Toggle::make('is_current')
                        ->label('Currently Studying')
                        ->inline(false)
                        ->live()
                        ->afterStateUpdated(fn (bool $state, Set $set) => $state ? $set('end_date', null) : null),
                ]),

            Section::make('Visibility & Ordering')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Select::make('profile_id')
                        ->label('Profile')
                        ->relationship('profile', 'display_name')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->default(fn (): ?int => Profile::query()->value('id')),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->helperText('Lower numbers appear first.'),
                    Toggle::make('is_visible')
                        ->label('Visible on About Page')
                        ->default(true)
                        ->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('institution')
                    ->label('Institution')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Education $record): ?string => $record->location),
                TextColumn::make('degree')
                    ->label('Degree')
                    ->searchable()
                    ->limit(45)
                    ->tooltip(fn (Education $record): string => $record->degree)
                    ->description(fn (Education $record): ?string => $record->field_of_study),
                TextColumn::make('period')
                    ->label('Period')
                    ->state(function (Education $record): string {
                        $start = $record->start_date?->format('Y') ?? '—';
                        $end = $record->is_current
                            ? 'Present'
                            : ($record->end_date?->format('Y') ?? '—');

                        if ($start === '—' && $end === '—') {
                            return '—';
                        }

                        return "{$start} — {$end}";
                    })
                    ->color('gray'),
                IconColumn::make('is_visible')
                    ->label('Visible')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_visible')
                    ->label('Visibility')
                    ->trueLabel('Visible only')
                    ->falseLabel('Hidden only'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
                RestoreAction::make()
                    ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
            ])
            ->emptyStateHeading('No education entries yet')
            ->emptyStateDescription('Add degrees, fellowships, or academic programs to showcase on your About page.');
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
            'index' => Pages\ListEducation::route('/'),
            'create' => Pages\CreateEducation::route('/create'),
            'edit' => Pages\EditEducation::route('/{record}/edit'),
        ];
    }
}
