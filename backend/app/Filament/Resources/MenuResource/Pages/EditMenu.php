<?php

declare(strict_types=1);

namespace App\Filament\Resources\MenuResource\Pages;

use App\Filament\Resources\MenuResource;
use App\Models\Menu;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMenu extends EditRecord
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Menu $record */
        $record = $this->record;
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return [
            Action::make('viewLive')
                ->label('View Live Site')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url($frontendUrl, shouldOpenInNewTab: true),
            DeleteAction::make()
                ->hidden(fn (): bool => in_array($record->key, MenuResource::SYSTEM_KEYS, true))
                ->after(fn () => app(RevalidationClient::class)->revalidate(['menus', 'settings'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['menus', 'settings']);
    }
}
