<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');
        $path = $this->record->slug === 'home' ? '/' : "/{$this->record->slug}";

        return [
            Action::make('preview_live')
                ->label('View Live Page')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url("{$frontendUrl}{$path}", shouldOpenInNewTab: true),
            DeleteAction::make()
                ->hidden(fn (): bool => (bool) $this->record->is_system),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate([
            'home',
            "page:{$this->record->slug}",
        ]);
    }
}
