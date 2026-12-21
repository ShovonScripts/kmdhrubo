<?php

declare(strict_types=1);

namespace App\Filament\Resources\LifeEventResource\Pages;

use App\Filament\Resources\LifeEventResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateLifeEvent extends CreateRecord
{
    protected static string $resource = LifeEventResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['life-events', 'home']);
    }
}
