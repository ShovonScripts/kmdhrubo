<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Filament\Widgets\ChartWidget;

class PublishingActivityChart extends ChartWidget
{
    protected static ?int $sort = 4;

    public ?string $filter = '6';

    protected ?string $heading = 'Monthly Publishing Output';

    protected ?string $maxHeight = '250px';

    protected function getFilters(): ?array
    {
        return [
            '6' => 'Last 6 months',
            '12' => 'Last 12 months',
        ];
    }

    public function getDescription(): ?string
    {
        $months = $this->filter === '12' ? 12 : 6;

        return "Articles, publications, talk shows & research (last {$months} months)";
    }

    protected function getData(): array
    {
        $months = $this->filter === '12' ? 12 : 6;

        $labels = [];
        $postsData = [];
        $pubsData = [];
        $mediaResearchData = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now('UTC')->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $labels[] = $month->format('M y');
            $postsData[] = Post::query()->published()->whereBetween('published_at', [$start, $end])->count();
            $pubsData[] = Publication::query()->published()->whereBetween('published_on', [$start->toDateString(), $end->toDateString()])->count();
            $mediaResearchData[] = TalkShow::query()->published()->whereBetween('published_at', [$start, $end])->count()
                + ResearchProject::query()->published()->whereBetween('published_at', [$start, $end])->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Articles',
                    'data' => $postsData,
                    'backgroundColor' => '#171717',
                    'borderRadius' => 5,
                ],
                [
                    'label' => 'Publications',
                    'data' => $pubsData,
                    'backgroundColor' => '#737373',
                    'borderRadius' => 5,
                ],
                [
                    'label' => 'Talks & Research',
                    'data' => $mediaResearchData,
                    'backgroundColor' => '#d4d4d4',
                    'borderRadius' => 5,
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
            'plugins' => [
                'legend' => [
                    'position' => 'top',
                    'align' => 'end',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 8,
                    ],
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'grid' => ['display' => false],
                ],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['color' => 'rgba(128, 128, 128, 0.12)'],
                ],
            ],
        ];
    }
}
