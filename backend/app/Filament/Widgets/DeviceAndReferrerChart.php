<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\AnalyticsSession;
use Filament\Widgets\ChartWidget;

class DeviceAndReferrerChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Audience by Device (30d)';

    protected ?string $description = 'Desktop, mobile, and tablet share';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $from = now('UTC')->subDays(30)->startOfDay();

        $desktop = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'desktop')->count();
        $mobile = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'mobile')->count();
        $tablet = AnalyticsSession::query()->where('started_at', '>=', $from)->where('device_type', 'tablet')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Sessions',
                    'data' => [$desktop, $mobile, $tablet],
                    'backgroundColor' => ['#262626', '#737373', '#d4d4d4'],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => ['Desktop', 'Mobile', 'Tablet'],
        ];
    }

    protected function getType(): string
    {
        return 'polarArea';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
        ];
    }
}
