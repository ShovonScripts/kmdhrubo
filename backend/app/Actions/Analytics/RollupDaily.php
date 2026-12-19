<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Models\AnalyticsDailySummary;
use App\Models\AnalyticsSession;

class RollupDaily
{
    public function handle(string $utcDate): AnalyticsDailySummary
    {
        $start = "{$utcDate} 00:00:00";
        $end = "{$utcDate} 23:59:59";

        $sessionsQuery = AnalyticsSession::query()->whereBetween('started_at', [$start, $end]);

        $sessionsCount = (clone $sessionsQuery)->count();
        $visitorsCount = (clone $sessionsQuery)->distinct('visitor_hash')->count('visitor_hash');
        $pageviewsCount = (int) (clone $sessionsQuery)->sum('pageviews');
        $engagedCount = (clone $sessionsQuery)->where('engaged', true)->count();
        $durationSum = (int) (clone $sessionsQuery)->sum('duration_seconds');
        $bounceCount = (clone $sessionsQuery)->where('pageviews', '<=', 1)->where('engaged', false)->count();

        return AnalyticsDailySummary::query()->updateOrCreate(
            ['date' => $utcDate],
            [
                'visitors' => $visitorsCount,
                'sessions' => $sessionsCount,
                'pageviews' => $pageviewsCount,
                'new_visitors' => $visitorsCount,
                'returning_visitors' => 0,
                'engaged_sessions' => $engagedCount,
                'total_duration_seconds' => $durationSum,
                'bounce_sessions' => $bounceCount,
                'updated_at' => now('UTC'),
            ],
        );
    }
}
