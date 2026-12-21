<?php

declare(strict_types=1);

namespace App\Filament\Resources\LiveEventResource\Pages;

use App\Filament\Resources\LiveEventResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateLiveEvent extends CreateRecord
{
    protected static string $resource = LiveEventResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['live-events', 'home']);
    }
}
