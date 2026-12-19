<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\ExperienceType;
use App\Filament\Resources\ExperienceResource\Pages;
use App\Models\Experience;
use App\Models\Profile;
use App\Services\Frontend\RevalidationClient;
use Carbon\Carbon;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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

class ExperienceResource extends Resource
{
    protected static ?string $model = Experience::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|\UnitEnum|null $navigationGroup = 'Profile & Bio';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        $typeOptions = collect(ExperienceType::cases())
            ->mapWithKeys(fn (ExperienceType $t): array => [$t->value => ucfirst($t->value)])
            ->all();

        return $schema->components([
            Section::make('Experience Details')
                ->description('Organization, role, category, and responsibilities displayed on your About page.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('type')
                        ->label('Experience Type')
                        ->options($typeOptions)
                        ->default(ExperienceType::Other->value)
                        ->inline()
                        ->grouped()
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('organization')
                        ->label('Organization')
                        ->required()
                        ->maxLength(190)
                        ->placeholder('e.g. The Daily Star'),
                    TextInput::make('role_title')
                        ->label('Role Title')
                        ->required()
                        ->maxLength(160)
                        ->placeholder('e.g. Senior Reporter & Media Analyst'),
                    TextInput::make('location')
                        ->label('Location')
                        ->maxLength(160)
                        ->placeholder('e.g. Dhaka, Bangladesh'),
                    Select::make('profile_id')
                        ->label('Profile')
                        ->relationship('profile', 'display_name')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->default(fn (): ?int => Profile::query()->value('id')),
                    Textarea::make('description')
                        ->label('Description (Optional)')
                        ->rows(3)
                        ->maxLength(2000)
                        ->placeholder('Key responsibilities, beat coverage, notable projects, or impact...')
                        ->columnSpanFull(),
                ]),

            Section::make('Timeline')
                ->description('Employment or fellowship dates displayed chronologically.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('start_date')
                        ->label('Start Date')
                        ->required()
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
                        ->label('Currently Working Here')
                        ->inline(false)
                        ->live()
                        ->afterStateUpdated(fn (bool $state, Set $set) => $state ? $set('end_date', null) : null),
                ]),

            Section::make('Visibility & Ordering')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_visible')
                        ->label('Visible on About Page')
                        ->default(true)
                        ->inline(false),
                    Toggle::make('show_on_timeline')
                        ->label('Show on Timeline')
                        ->default(true)
                        ->inline(false),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->helperText('Lower numbers appear first.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $typeOptions = collect(ExperienceType::cases())
            ->mapWithKeys(fn (ExperienceType $t): array => [$t->value => ucfirst($t->value)])
            ->all();

        return $table
            ->columns([
                TextColumn::make('organization')
                    ->label('Organization')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Experience $record): ?string => $record->location),
                TextColumn::make('role_title')
                    ->label('Role')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn (Experience $record): string => $record->role_title),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (ExperienceType|string $state): string => ucfirst($state instanceof ExperienceType ? $state->value : $state)),
                TextColumn::make('period')
                    ->label('Period')
                    ->state(function (Experience $record): string {
                        $start = $record->start_date->format('Y');
                        $end = $record->is_current
                            ? 'Present'
                            : ($record->end_date?->format('Y') ?? '—');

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
                SelectFilter::make('type')
                    ->options($typeOptions),
                TernaryFilter::make('is_visible')
                    ->label('Visibility')
                    ->trueLabel('Visible only')
                    ->falseLabel('Hidden only'),
                TernaryFilter::make('show_on_timeline')
                    ->label('Timeline')
                    ->trueLabel('On timeline')
                    ->falseLabel('Hidden from timeline'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
                    RestoreAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No experience entries yet')
            ->emptyStateDescription('Add roles, fellowships, or positions to display on your About page and timeline.');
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
            'index' => Pages\ListExperiences::route('/'),
            'create' => Pages\CreateExperience::route('/create'),
            'edit' => Pages\EditExperience::route('/{record}/edit'),
        ];
    }
}
