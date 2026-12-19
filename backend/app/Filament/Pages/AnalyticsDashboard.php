<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Widgets\DeviceAndReferrerChart;
use App\Filament\Widgets\VisitorsTrendChart;
use App\Models\AnalyticsSession;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Audience & Analytics';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Analytics';

    protected string $view = 'filament.pages.analytics-dashboard';

    public int $visitors = 0;

    public int $sessions = 0;

    public int $pageviews = 0;

    public float $engagedRate = 0.0;

    public int $realtimeVisitors = 0;

    /** @var list<array{path: string, views: int}> */
    public array $topPages = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('analytics.view');
    }

    public function mount(): void
    {
        $from = now('UTC')->subDays(30)->startOfDay();
        $base = AnalyticsSession::query()->where('started_at', '>=', $from);

        $this->sessions = (clone $base)->count();
        $this->visitors = (clone $base)->distinct('visitor_hash')->count('visitor_hash');
        $this->pageviews = (int) (clone $base)->sum('pageviews');
        $engaged = (clone $base)->where('engaged', true)->count();
        $this->engagedRate = $this->sessions > 0 ? round(($engaged / $this->sessions) * 100, 1) : 0.0;

        $this->realtimeVisitors = AnalyticsSession::query()
            ->where('last_seen_at', '>=', now('UTC')->subMinutes(5))
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $this->topPages = DB::table('analytics_events')
            ->where('occurred_at', '>=', $from)
            ->where('type', 'pageview')
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => ['path' => (string) $row->path, 'views' => (int) $row->views])
            ->all();
    }

    protected function getFooterWidgets(): array
    {
        return [
            VisitorsTrendChart::class,
            DeviceAndReferrerChart::class,
        ];
    }
}
