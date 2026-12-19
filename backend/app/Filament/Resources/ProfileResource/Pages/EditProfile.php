<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Actions\Content\SyncDerivedContent;
use App\Filament\Resources\ProfileResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditProfile extends EditRecord
{
    protected static string $resource = ProfileResource::class;

    public function getSubheading(): ?string
    {
        return 'Displayed on the About page, homepage, and site footer.';
    }

    protected function getHeaderActions(): array
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        return [
            Action::make('viewLive')
                ->label('View Live About')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url($frontendUrl.'/about', shouldOpenInNewTab: true),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $derived = app(SyncDerivedContent::class)->prepare($data['bio_json'] ?? null, false);

        return array_merge($data, [
            'bio_html' => $derived['content_html'],
            'bio_text' => $derived['content_text'],
        ]);
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['profile', 'settings', 'home']);
    }
}
