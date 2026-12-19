<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExperienceResource\Pages;

use App\Filament\Resources\ExperienceResource;
use App\Models\Experience;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExperiences extends ListRecords
{
    protected static string $resource = ExperienceResource::class;

    public function getSubheading(): ?string
    {
        $total = Experience::query()->count();
        $visible = Experience::query()->where('is_visible', true)->count();

        return "Work roles and timeline positions — {$total} total, {$visible} visible.";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Experience'),
        ];
    }
}
