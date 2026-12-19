<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Site & Pages';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Redirect Rule')
                ->description('Map an old URL path to a new destination or return 410 Gone. Saving syncs the Next.js edge proxy automatically.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('status_code')
                        ->label('HTTP Status Code')
                        ->options([
                            301 => '301 Permanent',
                            302 => '302 Temporary',
                            307 => '307 Temporary',
                            308 => '308 Permanent',
                            410 => '410 Gone',
                        ])
                        ->inline()
                        ->grouped()
                        ->default(301)
                        ->live()
                        ->required()
                        ->helperText('Use 301 for permanently moved URLs (SEO friendly). Use 410 when a page is permanently removed.')
                        ->columnSpanFull(),
                    TextInput::make('from_path')
                        ->label('From Path')
                        ->required()
                        ->maxLength(512)
                        ->placeholder('/old-article-slug')
                        ->helperText('Relative path on your site (leading slash is added automatically).')
                        ->rule(function (?Redirect $record) {
                            return function (string $attribute, mixed $value, callable $fail) use ($record): void {
                                $normalized = '/'.ltrim(trim((string) $value), '/');
                                $hash = hash('sha256', strtolower($normalized));
                                $exists = Redirect::query()
                                    ->where('from_path_hash', $hash)
                                    ->when($record !== null, fn ($q) => $q->where('id', '!=', $record->id))
                                    ->exists();
                                if ($exists) {
                                    $fail("A redirect rule already exists for {$normalized}.");
                                }
                            };
                        }),
                    TextInput::make('to_url')
                        ->label('Destination URL / Path')
                        ->maxLength(2048)
                        ->placeholder('/blog/new-article-slug or https://...')
                        ->helperText('Internal path or full https:// URL.')
                        ->visible(fn (Get $get): bool => (int) ($get('status_code') ?? 301) !== 410)
                        ->required(fn (Get $get): bool => (int) ($get('status_code') ?? 301) !== 410)
                        ->rule(function (Get $get) {
                            return function (string $attribute, mixed $value, callable $fail) use ($get): void {
                                if ((int) ($get('status_code') ?? 301) === 410) {
                                    return;
                                }
                                $from = '/'.ltrim(trim((string) ($get('from_path') ?? '')), '/');
                                $to = trim((string) $value);
                                if ($to !== '' && strtolower($from) === strtolower($to)) {
                                    $fail('Destination cannot be the same as From Path.');
                                }
                            };
                        }),
                ]),

            Section::make('Options & Notes')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_active')
                        ->label('Active Rule')
                        ->helperText('Turn off to pause this redirect without deleting it.')
                        ->default(true),
                    TextInput::make('note')
                        ->label('Internal Note (Optional)')
                        ->maxLength(255)
                        ->placeholder('e.g. Renamed post slug during editorial review'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return $table
            ->columns([
                TextColumn::make('from_path')
                    ->label('From Path')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(36)
                    ->description(fn (Redirect $record): ?string => $record->note ?: ($record->is_auto ? 'Auto-created on slug change' : null)),
                TextColumn::make('to_url')
                    ->label('Destination')
                    ->searchable()
                    ->limit(38)
                    ->placeholder('— (410 Gone)')
                    ->formatStateUsing(fn (?string $state, Redirect $record): string => $record->status_code === 410 ? '— (410 Gone)' : ((string) $state ?: '—')),
                TextColumn::make('status_code')
                    ->label('Code')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueColor('primary')
                    ->falseColor('gray'),
                TextColumn::make('hits')
                    ->label('Hits')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_code')
                    ->label('Code')
                    ->options([
                        301 => '301 Permanent',
                        302 => '302 Temporary',
                        307 => '307 Temporary',
                        308 => '308 Permanent',
                        410 => '410 Gone',
                    ]),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('is_auto')->label('Auto-created'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('toggleActive')
                        ->label(fn (Redirect $record): string => $record->is_active ? 'Disable' : 'Enable')
                        ->icon(fn (Redirect $record): string => $record->is_active ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                        ->action(function (Redirect $record, RevalidationClient $revalidation): void {
                            $record->update(['is_active' => ! $record->is_active]);
                            $revalidation->revalidate(['redirects']);
                            Notification::make()->title($record->is_active ? 'Redirect enabled' : 'Redirect disabled')->success()->send();
                        }),
                    Action::make('testRedirect')
                        ->label('Test on Site')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Redirect $record): string => "{$frontendUrl}{$record->from_path}", shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['redirects'])),
                ]),
            ])
            ->emptyStateHeading('No redirect rules yet')
            ->emptyStateDescription('Create a 301/302/410 redirect rule to preserve SEO links when URLs change.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }
}
