<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\AnalyticsSession;
use Filament\Widgets\ChartWidget;

class DeviceAndReferrerChart extends ChartWidget
{
    protected static ?int $sort = 5;

    public ?string $filter = 'device';

    protected ?string $heading = 'Audience Breakdown (30d)';

    protected ?string $maxHeight = '250px';

    protected function getFilters(): ?array
    {
        return [
            'device' => 'By Device',
            'referrer' => 'By Traffic Source',
            'browser' => 'By Browser',
        ];
    }

    public function getDescription(): ?string
    {
        $from = now('UTC')->subDays(30)->startOfDay();
        $total = AnalyticsSession::query()->where('started_at', '>=', $from)->count();

        $mode = match ($this->filter) {
            'referrer' => 'Direct, search, social & referral',
            'browser' => 'Top visitor browsers',
            default => 'Desktop, mobile & tablet share',
        };

        return "{$mode} · ".number_format($total).' sessions';
    }

    protected function getData(): array
    {
        $from = now('UTC')->subDays(30)->startOfDay();

        if ($this->filter === 'referrer') {
            $direct = AnalyticsSession::query()->where('started_at', '>=', $from)->where('referrer_type', 'direct')->count();
            $search = AnalyticsSession::query()->where('started_at', '>=', $from)->where('referrer_type', 'search')->count();
            $social = AnalyticsSession::query()->where('started_at', '>=', $from)->where('referrer_type', 'social')->count();
            $referral = AnalyticsSession::query()->where('started_at', '>=', $from)->where('referrer_type', 'referral')->count();

            return [
                'datasets' => [
                    [
                        'label' => 'Sessions',
                        'data' => [$direct, $search, $social, $referral],
                        'backgroundColor' => ['#171717', '#525252', '#8c8c8c', '#d4d4d4'],
                        'borderWidth' => 0,
                        'hoverOffset' => 8,
                    ],
                ],
                'labels' => ['Direct', 'Search', 'Social', 'Referral'],
            ];
        }

        if ($this->filter === 'browser') {
            $rows = AnalyticsSession::query()
                ->where('started_at', '>=', $from)
                ->selectRaw('COALESCE(browser, \'Other\') as name, COUNT(*) as total')
                ->groupBy('name')
                ->orderByDesc('total')
                ->limit(4)
                ->get();

            return [
                'datasets' => [
                    [
                        'label' => 'Sessions',
                        'data' => $rows->pluck('total')->map(fn ($v): int => (int) $v)->all(),
                        'backgroundColor' => ['#171717', '#525252', '#8c8c8c', '#d4d4d4'],
                        'borderWidth' => 0,
                        'hoverOffset' => 8,
                    ],
                ],
                'labels' => $rows->pluck('name')->map(fn ($v): string => (string) $v)->all(),
            ];
        }

        $desktop = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'desktop')->count();
        $mobile = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'mobile')->count();
        $tablet = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'tablet')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Sessions',
                    'data' => [$desktop, $mobile, $tablet],
                    'backgroundColor' => ['#171717', '#737373', '#d4d4d4'],
                    'borderWidth' => 0,
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => ['Desktop', 'Mobile', 'Tablet'],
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
            'cutout' => '64%',
            'plugins' => [
                'legend' => [
                    'position' => 'right',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 8,
                        'padding' => 14,
                    ],
                ],
            ],
        ];
    }
}
