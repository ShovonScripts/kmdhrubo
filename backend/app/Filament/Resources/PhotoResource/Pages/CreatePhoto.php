<?php

declare(strict_types=1);

namespace App\Filament\Resources\PhotoResource\Pages;

use App\Filament\Resources\PhotoResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreatePhoto extends CreateRecord
{
    protected static string $resource = PhotoResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['photography', 'home']);
    }
}
