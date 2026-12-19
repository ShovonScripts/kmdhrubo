<?php

declare(strict_types=1);

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateRedirect extends CreateRecord
{
    protected static string $resource = RedirectResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ((int) ($data['status_code'] ?? 301) === 410) {
            $data['to_url'] = '';
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['redirects']);
    }
}
