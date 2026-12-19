<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addAdmin')
                ->label('Add Admin / User')
                ->icon('heroicon-o-user-plus')
                ->color('gray')
                ->url(UserResource::getUrl('create')),
            CreateAction::make()
                ->label('New Role'),
        ];
    }
}
