<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\AnalyticsSession;
use Filament\Widgets\ChartWidget;

class VisitorsTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    public ?string $filter = '14';

    protected ?string $heading = 'Traffic & Engagement';

    protected ?string $maxHeight = '270px';

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    protected function getFilters(): ?array
    {
        return [
            '7' => 'Last 7 days',
            '14' => 'Last 14 days',
            '30' => 'Last 30 days',
        ];
    }

    public function getDescription(): ?string
    {
        $days = in_array($this->filter, ['7', '14', '30'], true) ? (int) $this->filter : 14;
        $from = now('UTC')->subDays($days - 1)->startOfDay();

        $sessions = AnalyticsSession::query()->where('started_at', '>=', $from);
        $visitors = (clone $sessions)->distinct('visitor_hash')->count('visitor_hash');
        $pageviews = (int) (clone $sessions)->sum('pageviews');
        $totalSessions = (clone $sessions)->count();
        $engaged = (clone $sessions)->where('engaged', true)->count();
        $engagementRate = $totalSessions > 0 ? round(($engaged / $totalSessions) * 100) : 0;

        return number_format($visitors).' visitors · '.number_format($pageviews)." pageviews · {$engagementRate}% engaged";
    }

    protected function getData(): array
    {
        $days = in_array($this->filter, ['7', '14', '30'], true) ? (int) $this->filter : 14;

        $labels = [];
        $visitors = [];
        $pageviews = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now('UTC')->subDays($i);
            $dateStr = $day->toDateString();
            $labels[] = $day->format('M j');

            $query = AnalyticsSession::query()->whereBetween('started_at', [
                "{$dateStr} 00:00:00",
                "{$dateStr} 23:59:59",
            ]);

            $visitors[] = (clone $query)->distinct('visitor_hash')->count('visitor_hash');
            $pageviews[] = (int) $query->sum('pageviews');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pageviews',
                    'data' => $pageviews,
                    'borderColor' => '#262626',
                    'backgroundColor' => 'rgba(38, 38, 38, 0.14)',
                    'borderWidth' => 2,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'fill' => true,
                    'tension' => 0.38,
                ],
                [
                    'label' => 'Unique Visitors',
                    'data' => $visitors,
                    'borderColor' => '#8c8c8c',
                    'backgroundColor' => 'rgba(140, 140, 140, 0.10)',
                    'borderWidth' => 2,
                    'borderDash' => [4, 4],
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'fill' => true,
                    'tension' => 0.38,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'interaction' => [
                'mode' => 'index',
                'intersect' => false,
            ],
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
                    'grid' => ['display' => false],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['color' => 'rgba(128, 128, 128, 0.12)'],
                ],
            ],
        ];
    }
}
