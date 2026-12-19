<?php

declare(strict_types=1);

namespace App\Filament\Resources\ResearchProjectResource\Pages;

use App\Filament\Resources\ResearchProjectResource;
use Filament\Resources\Pages\CreateRecord;

class CreateResearchProject extends CreateRecord
{
    protected static string $resource = ResearchProjectResource::class;
}
