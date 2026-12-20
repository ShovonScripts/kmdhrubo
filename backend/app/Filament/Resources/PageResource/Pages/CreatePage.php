<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages;

use App\Actions\Content\SyncDerivedContent;
use App\Filament\Resources\PageResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $derived = app(SyncDerivedContent::class)->prepare($data['content_json'] ?? null, false);

        return array_merge($data, [
            'content_html' => $derived['content_html'],
            'content_text' => $derived['content_text'],
        ]);
    }

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate([
            'home',
            "page:{$this->record->slug}",
        ]);
    }
}
