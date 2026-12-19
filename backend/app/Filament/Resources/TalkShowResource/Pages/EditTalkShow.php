<?php

declare(strict_types=1);

namespace App\Filament\Resources\TalkShowResource\Pages;

use App\Enums\ContentStatus;
use App\Enums\TalkShowMode;
use App\Filament\Resources\TalkShowResource;
use App\Models\TalkShow;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTalkShow extends EditRecord
{
    protected static string $resource = TalkShowResource::class;

    protected function getHeaderActions(): array
    {
        /** @var TalkShow $record */
        $record = $this->record;

        return [
            Action::make('viewLive')
                ->label('View Live')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible($record->status === ContentStatus::Published)
                ->url(
                    $record->mode === TalkShowMode::External && $record->external_url
                        ? $record->external_url
                        : rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/talk-shows/'.$record->slug,
                    shouldOpenInNewTab: true,
                ),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['talk-shows', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['talk-shows', 'home']);
    }
}
