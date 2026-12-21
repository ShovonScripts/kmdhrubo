<?php

declare(strict_types=1);

namespace App\Filament\Resources\LifeEventResource\Pages;

use App\Filament\Resources\LifeEventResource;
use App\Models\LifeEvent;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLifeEvent extends EditRecord
{
    protected static string $resource = LifeEventResource::class;

    protected function getHeaderActions(): array
    {
        /** @var LifeEvent $record */
        $record = $this->record;
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return [
            Action::make('viewFrontend')
                ->label('View Timeline')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url("{$frontendUrl}/life-events", shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['life-events', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['life-events', 'home']);
    }
}
