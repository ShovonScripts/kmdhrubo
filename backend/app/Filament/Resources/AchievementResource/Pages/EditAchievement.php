<?php

declare(strict_types=1);

namespace App\Filament\Resources\AchievementResource\Pages;

use App\Filament\Resources\AchievementResource;
use App\Models\Achievement;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAchievement extends EditRecord
{
    protected static string $resource = AchievementResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Achievement $record */
        $record = $this->record;

        return [
            Action::make('openUrl')
                ->label('Open Verification')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(filled($record->url))
                ->url((string) $record->url, shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['achievements', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['achievements', 'home']);
    }
}
