<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\TagResource\Pages;
use App\Models\Tag;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TagResource extends Resource
{
    protected static ?string $model = Tag::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Media & Taxonomy';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tag Details')
                ->description('Create reusable topic labels shared across Articles, Talk Shows, Publications, Research, and Photos.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(80)
                        ->placeholder('e.g. Investigative Journalism')
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => ($operation === 'create' && $state) ? $set('slug', Str::slug($state)) : null),
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100)
                        ->placeholder('investigative-journalism')
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->validationMessages([
                            'regex' => 'Use lowercase letters, numbers, and single hyphens only.',
                        ])
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (?string $state, Set $set) => $state !== null ? $set('slug', Str::slug($state)) : null)
                        ->helperText(fn (Get $get): string => 'URL path: /blog/tag/'.(filled($get('slug')) ? Str::slug((string) $get('slug')) : '{slug}')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->select('tags.*')
                ->selectSub(
                    DB::table('post_tag')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('post_tag.tag_id', 'tags.id'),
                    'posts_usage_count',
                )
                ->selectSub(
                    DB::table('taggables')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('taggables.tag_id', 'tags.id'),
                    'other_usage_count',
                ))
            ->columns([
                TextColumn::make('name')
                    ->label('Tag')
                    ->searchable(['name', 'slug'])
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Tag $record): string => '#'.$record->slug),
                TextColumn::make('usage_total')
                    ->label('Usage')
                    ->state(fn (Tag $record): int => (int) ($record->getAttribute('posts_usage_count') ?? 0) + (int) ($record->getAttribute('other_usage_count') ?? 0))
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'Unused' : ($state === 1 ? '1 item' : "{$state} items"))
                    ->badge()
                    ->color('gray')
                    ->tooltip(function (Tag $record): string {
                        $posts = (int) ($record->getAttribute('posts_usage_count') ?? 0);
                        $other = (int) ($record->getAttribute('other_usage_count') ?? 0);

                        return "{$posts} article".($posts === 1 ? '' : 's')." · {$other} other item".($other === 1 ? '' : 's');
                    }),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->color('gray'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('viewLive')
                        ->label('View Live')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Tag $record): string => $frontendUrl.'/blog/tag/'.$record->slug, shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->after(fn () => app(RevalidationClient::class)->revalidate(['tags', 'posts', 'post-list', 'home'])),
                ]),
            ])
            ->emptyStateHeading('No tags yet')
            ->emptyStateDescription('Create tags to label and connect articles, talk shows, publications, research, and photos.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTags::route('/'),
            'create' => Pages\CreateTag::route('/create'),
            'edit' => Pages\EditTag::route('/{record}/edit'),
        ];
    }
}
