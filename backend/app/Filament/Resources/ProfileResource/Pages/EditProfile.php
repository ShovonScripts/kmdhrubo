<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Actions\Content\SyncDerivedContent;
use App\Filament\Resources\ProfileResource;
use Filament\Resources\Pages\EditRecord;

class EditProfile extends EditRecord
{
    protected static string $resource = ProfileResource::class;

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $derived = app(SyncDerivedContent::class)->prepare($data['bio_json'] ?? null, false);

        return array_merge($data, [
            'bio_html' => $derived['content_html'],
            'bio_text' => $derived['content_text'],
        ]);
    }
}
