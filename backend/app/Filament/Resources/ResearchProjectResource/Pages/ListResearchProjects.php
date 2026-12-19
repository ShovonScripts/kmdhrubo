<?php

declare(strict_types=1);

namespace App\Filament\Resources\ResearchProjectResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\ResearchProjectResource;
use App\Models\ResearchProject;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListResearchProjects extends ListRecords
{
    protected static string $resource = ResearchProjectResource::class;

    public function getSubheading(): ?string
    {
        $total = ResearchProject::query()->count();
        $published = ResearchProject::query()->where('status', ContentStatus::Published->value)->count();
        $featured = ResearchProject::query()->where('is_featured', true)->count();

        return "Papers, reports, datasets, and ongoing research — {$total} total ({$published} published · {$featured} featured).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Research'),
        ];
    }
}
