<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Post;
use App\Models\Publication;
use Filament\Widgets\ChartWidget;

class PublishingActivityChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Monthly Publishing Output';

    protected ?string $description = 'Articles and external publications (last 6 months)';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $labels = [];
        $postsData = [];
        $pubsData = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now('UTC')->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $labels[] = $month->format('M Y');
            $postsData[] = Post::query()->published()->whereBetween('published_at', [$start, $end])->count();
            $pubsData[] = Publication::query()->published()->whereBetween('published_on', [$start->toDateString(), $end->toDateString()])->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Articles',
                    'data' => $postsData,
                    'backgroundColor' => '#404040',
                    'borderRadius' => 4,
                ],
                [
                    'label' => 'Publications',
                    'data' => $pubsData,
                    'backgroundColor' => '#a3a3a3',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
        ];
    }
}
