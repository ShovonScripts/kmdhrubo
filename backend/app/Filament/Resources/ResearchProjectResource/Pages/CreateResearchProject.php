<?php

declare(strict_types=1);

namespace App\Filament\Resources\ResearchProjectResource\Pages;

use App\Filament\Resources\ResearchProjectResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;

class CreateResearchProject extends CreateRecord
{
    protected static string $resource = ResearchProjectResource::class;

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['research', 'home']);
    }
}
