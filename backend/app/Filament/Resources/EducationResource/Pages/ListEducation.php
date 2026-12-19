<?php

declare(strict_types=1);

namespace App\Filament\Resources\EducationResource\Pages;

use App\Filament\Resources\EducationResource;
use App\Models\Education;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEducation extends ListRecords
{
    protected static string $resource = EducationResource::class;

    public function getSubheading(): ?string
    {
        $total = Education::query()->count();
        $visible = Education::query()->where('is_visible', true)->count();

        return "Degrees and programs on your About page — {$total} total, {$visible} visible.";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Education'),
        ];
    }
}
