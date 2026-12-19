<?php

declare(strict_types=1);

namespace App\Filament\Resources\PhotoResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\PhotoResource;
use App\Models\Photo;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhotos extends ListRecords
{
    protected static string $resource = PhotoResource::class;

    public function getSubheading(): ?string
    {
        $total = Photo::query()->count();
        $published = Photo::query()->where('status', ContentStatus::Published->value)->count();
        $featured = Photo::query()->where('is_featured', true)->count();

        return "Documentary photography archive — {$total} photos ({$published} published · {$featured} featured).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Photo'),
        ];
    }
}
