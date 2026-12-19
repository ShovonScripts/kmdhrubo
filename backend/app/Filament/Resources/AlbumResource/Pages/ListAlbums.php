<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlbumResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\AlbumResource;
use App\Models\Album;
use App\Models\Photo;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAlbums extends ListRecords
{
    protected static string $resource = AlbumResource::class;

    public function getSubheading(): ?string
    {
        $total = Album::query()->count();
        $published = Album::query()->where('status', ContentStatus::Published->value)->count();
        $photos = Photo::query()->count();

        return "Curated documentary photography series — {$total} albums ({$published} published · {$photos} photos total).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Album'),
        ];
    }
}
