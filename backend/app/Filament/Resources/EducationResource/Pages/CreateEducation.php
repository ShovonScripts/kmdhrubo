<?php

declare(strict_types=1);

namespace App\Filament\Resources\EducationResource\Pages;

use App\Filament\Resources\EducationResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateEducation extends CreateRecord
{
    protected static string $resource = EducationResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['profile', 'home']);
    }
}
