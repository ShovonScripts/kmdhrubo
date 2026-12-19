<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Achievement;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Filament\Widgets\ChartWidget;

class ContentBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Content Portfolio Mix';

    protected ?string $description = 'Published items across all modules';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'data' => [
                        Post::query()->published()->count(),
                        Publication::query()->published()->count(),
                        TalkShow::query()->published()->count(),
                        ResearchProject::query()->published()->count(),
                        Photo::query()->published()->count(),
                        Achievement::query()->published()->count(),
                    ],
                    'backgroundColor' => [
                        '#171717',
                        '#404040',
                        '#636363',
                        '#858585',
                        '#a8a8a8',
                        '#d4d4d4',
                    ],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => ['Articles', 'Publications', 'Talk Shows', 'Research', 'Photos', 'Achievements'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
        ];
    }
}
