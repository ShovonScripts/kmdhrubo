<?php

declare(strict_types=1);

namespace App\Filament\Resources\AchievementResource\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\AchievementResource;
use App\Models\Achievement;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAchievements extends ListRecords
{
    protected static string $resource = AchievementResource::class;

    public function getSubheading(): ?string
    {
        $total = Achievement::query()->count();
        $published = Achievement::query()->where('status', ContentStatus::Published->value)->count();
        $timeline = Achievement::query()->where('show_on_timeline', true)->count();

        return "Awards, fellowships, honors, and recognitions — {$total} total ({$published} published · {$timeline} on timeline).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Achievement'),
        ];
    }
}
