<?php

declare(strict_types=1);

namespace App\Filament\Resources\LifeEventResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\LifeEventResource;
use App\Models\LifeEvent;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLifeEvents extends ListRecords
{
    protected static string $resource = LifeEventResource::class;

    public function getSubheading(): ?string
    {
        $total = LifeEvent::query()->count();
        $published = LifeEvent::query()->where('status', ContentStatus::Published->value)->count();
        $withVideo = LifeEvent::query()->whereNotNull('youtube_id')->count();

        return "Dated milestones with photos and YouTube videos — {$total} total ({$published} published · {$withVideo} with video).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Life Event'),
        ];
    }
}
