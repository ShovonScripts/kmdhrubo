<?php

declare(strict_types=1);

namespace App\Filament\Resources\EducationResource\Pages;

use App\Filament\Resources\EducationResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditEducation extends EditRecord
{
    protected static string $resource = EducationResource::class;

    protected function getHeaderActions(): array
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return [
            Action::make('viewLive')
                ->label('View Live About')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url($frontendUrl.'/about', shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
            RestoreAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['profile', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['profile', 'home']);
    }
}
