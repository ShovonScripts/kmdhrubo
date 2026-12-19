<?php

declare(strict_types=1);

namespace App\Filament\Resources\PhotoResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\PhotoResource;
use App\Models\Photo;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPhoto extends EditRecord
{
    protected static string $resource = PhotoResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Photo $record */
        $record = $this->record;

        return [
            Action::make('viewLive')
                ->label('View Live')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible($record->status === ContentStatus::Published)
                ->url(rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/photography/photos/'.$record->slug, shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['photography', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['photography', 'home']);
    }
}
