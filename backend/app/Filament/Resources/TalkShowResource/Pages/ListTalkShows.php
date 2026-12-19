<?php

declare(strict_types=1);

namespace App\Filament\Resources\TalkShowResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\TalkShowResource;
use App\Models\TalkShow;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTalkShows extends ListRecords
{
    protected static string $resource = TalkShowResource::class;

    public function getSubheading(): ?string
    {
        $total = TalkShow::query()->count();
        $published = TalkShow::query()->where('status', ContentStatus::Published->value)->count();
        $featured = TalkShow::query()->where('is_featured', true)->count();

        return "Manage broadcast appearances, YouTube embeds, and external links — {$total} total ({$published} published · {$featured} featured).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Talk Show'),
        ];
    }
}
