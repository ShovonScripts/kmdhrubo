<?php

declare(strict_types=1);

namespace App\Filament\Resources\PublicationResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\PublicationResource;
use App\Models\MediaOrganization;
use App\Models\Publication;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPublications extends ListRecords
{
    protected static string $resource = PublicationResource::class;

    public function getSubheading(): ?string
    {
        $total = Publication::query()->count();
        $published = Publication::query()->where('status', ContentStatus::Published->value)->count();
        $outlets = MediaOrganization::query()->count();

        return "External press clippings, op-eds, and media outlets — {$total} total ({$published} published across {$outlets} outlets).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Publication'),
        ];
    }
}
