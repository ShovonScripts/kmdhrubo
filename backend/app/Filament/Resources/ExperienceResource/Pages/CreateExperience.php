<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExperienceResource\Pages;

use App\Filament\Resources\ExperienceResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateExperience extends CreateRecord
{
    protected static string $resource = ExperienceResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['profile', 'home']);
    }
}
