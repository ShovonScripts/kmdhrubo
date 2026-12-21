<?php

declare(strict_types=1);

namespace App\Filament\Resources\LiveEventResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\LiveEventResource;
use App\Models\LiveEvent;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLiveEvent extends EditRecord
{
    protected static string $resource = LiveEventResource::class;

    protected function getHeaderActions(): array
    {
        /** @var LiveEvent $record */
        $record = $this->record;

        return [
            Action::make('viewLive')
                ->label('View on Site')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible($record->status === ContentStatus::Published)
                ->url(
                    rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/live-events/'.$record->slug,
                    shouldOpenInNewTab: true,
                ),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['live-events', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['live-events', 'home']);
    }
}
