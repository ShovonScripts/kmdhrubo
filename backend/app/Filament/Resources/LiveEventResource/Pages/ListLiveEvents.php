<?php

declare(strict_types=1);

namespace App\Filament\Resources\LiveEventResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\LiveEventResource;
use App\Models\LiveEvent;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLiveEvents extends ListRecords
{
    protected static string $resource = LiveEventResource::class;

    public function getSubheading(): ?string
    {
        $total = LiveEvent::query()->count();
        $published = LiveEvent::query()->where('status', ContentStatus::Published->value)->count();
        $liveNow = LiveEvent::query()->get()->filter(fn (LiveEvent $e): bool => $e->effectiveState() === 'live')->count();

        return "Schedule live broadcasts, talks, and events with images or YouTube streams — {$total} total ({$published} published · {$liveNow} live now).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Live Event'),
        ];
    }
}
