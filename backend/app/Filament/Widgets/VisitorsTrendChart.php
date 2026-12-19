<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\AnalyticsSession;
use Filament\Widgets\ChartWidget;

class VisitorsTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Traffic & Engagement (14 Days)';

    protected ?string $description = 'Daily unique visitors and pageviews';

    protected int|string|array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    protected function getData(): array
    {
        $labels = [];
        $visitors = [];
        $pageviews = [];

        for ($i = 13; $i >= 0; $i--) {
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
                    'borderColor' => '#1e3a8a',
                    'backgroundColor' => 'rgba(30, 58, 138, 0.10)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Visitors',
                    'data' => $visitors,
                    'borderColor' => '#60a5fa',
                    'backgroundColor' => 'rgba(96, 165, 250, 0.06)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
