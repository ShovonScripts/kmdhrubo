<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & Access';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Roles & Access';

    public static function form(Schema $schema): Schema
    {
        $totalPermissions = Permission::query()->count();

        return $schema->components([
            Section::make('Role Setup')
                ->description('Just enter a role name and optionally pick an access preset. No manual permissions are required to save.')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Role Name')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(80)
                        ->placeholder('e.g. Co-Admin, Assistant Editor, Reviewer'),
                    ToggleButtons::make('access_preset')
                        ->label('Quick Access Preset (Optional)')
                        ->options([
                            'no_permissions' => 'No Permissions',
                            'full_admin' => 'Full Admin',
                            'editor' => 'Editor',
                            'author' => 'Author',
                            'viewer' => 'Viewer',
                        ])
                        ->inline()
                        ->grouped()
                        ->dehydrated(false)
                        ->live()
                        ->default('no_permissions')
                        ->helperText('Pick a preset to auto-fill permissions with one click, or leave on "No Permissions".')
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === null) {
                                return;
                            }
                            $set('permissions', self::permissionIdsForPreset($state));
                        })
                        ->afterStateHydrated(function (ToggleButtons $component, ?Role $record): void {
                            if (! $record) {
                                $component->state('no_permissions');

                                return;
                            }
                            $count = $record->permissions()->count();
                            $all = Permission::query()->count();
                            if ($count === 0) {
                                $component->state('no_permissions');
                            } elseif ($all > 0 && $count >= $all) {
                                $component->state('full_admin');
                            } else {
                                $component->state(null);
                            }
                        }),
                ]),

            Section::make('Advanced Permissions (Optional)')
                ->description("Only open this if you want to fine-tune individual permissions ({$totalPermissions} total). Use Select All / Deselect All for speed.")
                ->collapsed()
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('permissions')
                        ->label('Permissions')
                        ->relationship('permissions', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Permission $record): string => self::formatPermissionLabel($record->name))
                        ->columns(3)
                        ->searchable()
                        ->bulkToggleable()
                        ->helperText('Optional — you can save a role with zero permissions selected.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $total = Permission::query()->count();

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Role')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('permissions_count')
                    ->counts('permissions')
                    ->label('Access Level')
                    ->badge()
                    ->formatStateUsing(function (mixed $state) use ($total): string {
                        $count = (int) $state;
                        if ($total > 0 && $count >= $total) {
                            return 'Full Access';
                        }
                        if ($count === 0) {
                            return 'No Permissions';
                        }

                        return "{$count} permissions";
                    }),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Users')
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => $record->name === 'Super Admin'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }

    /** @return list<int> */
    public static function permissionIdsForPreset(string $preset): array
    {
        $query = Permission::query();

        return match ($preset) {
            'no_permissions' => [],
            'full_admin' => $query->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
            'editor' => $query->whereIn('name', self::editorPermissionNames())->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
            'author' => $query->whereIn('name', self::authorPermissionNames())->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
            'viewer' => $query->where(function ($q): void {
                $q->where('name', 'like', '%.view_any')
                    ->orWhere('name', 'like', '%.view')
                    ->orWhereIn('name', ['analytics.view', 'analytics.export']);
            })->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
            default => [],
        };
    }

    public static function formatPermissionLabel(string $name): string
    {
        $parts = explode('.', $name, 2);
        if (count($parts) === 2) {
            $group = ucwords(str_replace('_', ' ', $parts[0]));
            $action = ucwords(str_replace('_', ' ', $parts[1]));

            return "{$group} — {$action}";
        }

        return ucwords(str_replace('_', ' ', $name));
    }

    /** @return list<string> */
    private static function editorPermissionNames(): array
    {
        $perms = ['media.manage', 'analytics.view'];
        foreach (['post', 'talk_show', 'publication', 'research', 'album', 'photo', 'achievement', 'category', 'tag', 'media'] as $res) {
            foreach (['view_any', 'view', 'create', 'update', 'delete', 'restore', 'publish'] as $act) {
                $perms[] = "{$res}.{$act}";
            }
        }
        foreach (['page', 'profile', 'education', 'experience', 'contact'] as $res) {
            foreach (['view_any', 'view', 'update'] as $act) {
                $perms[] = "{$res}.{$act}";
            }
        }

        return $perms;
    }

    /** @return list<string> */
    private static function authorPermissionNames(): array
    {
        $perms = [
            'tag.view_any',
            'tag.view',
            'tag.create',
            'category.view_any',
            'category.view',
            'media.view_any',
            'media.view',
            'media.create',
            'media.delete',
        ];
        foreach (['post', 'talk_show', 'publication', 'research', 'album', 'photo', 'achievement'] as $res) {
            foreach (['view_any', 'view', 'create', 'update'] as $act) {
                $perms[] = "{$res}.{$act}";
            }
        }

        return $perms;
    }
}
