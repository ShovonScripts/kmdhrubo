<?php

declare(strict_types=1);

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnalyticsController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        abort_unless((bool) Auth::user()?->can('analytics.view'), 403);

        $days = max(1, min(90, (int) $request->integer('days', 30)));
        $from = now('UTC')->subDays($days)->startOfDay();

        $sessions = AnalyticsSession::query()->where('started_at', '>=', $from);

        $totalSessions = (clone $sessions)->count();
        $uniqueVisitors = (clone $sessions)->distinct('visitor_hash')->count('visitor_hash');
        $totalPageviews = (int) (clone $sessions)->sum('pageviews');
        $engagedSessions = (clone $sessions)->where('engaged', true)->count();

        $topPages = AnalyticsEvent::query()
            ->where('occurred_at', '>=', $from)
            ->where('type', 'pageview')
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => ['path' => $row->path, 'views' => (int) $row->views])
            ->all();

        return response()->json([
            'data' => [
                'days' => $days,
                'visitors' => $uniqueVisitors,
                'sessions' => $totalSessions,
                'pageviews' => $totalPageviews,
                'engaged_rate' => $totalSessions > 0 ? round(($engagedSessions / $totalSessions) * 100, 1) : 0,
                'top_pages' => $topPages,
            ],
        ]);
    }

    public function realtime(): JsonResponse
    {
        abort_unless((bool) Auth::user()?->can('analytics.view'), 403);

        $since = now('UTC')->subMinutes(5);
        $activeVisitors = AnalyticsSession::query()
            ->where('last_seen_at', '>=', $since)
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $recentEvents = AnalyticsEvent::query()
            ->where('occurred_at', '>=', $since)
            ->latest('occurred_at')
            ->limit(15)
            ->get(['type', 'path', 'occurred_at'])
            ->map(fn (AnalyticsEvent $e): array => [
                'type' => $e->type,
                'path' => $e->path,
                'occurred_at' => $e->occurred_at->toIso8601ZuluString(),
            ])
            ->all();

        return response()->json([
            'data' => [
                'active_visitors' => $activeVisitors,
                'recent_events' => $recentEvents,
            ],
        ]);
    }
}
