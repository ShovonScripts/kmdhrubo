<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AnalyticsEvent;
use App\Models\AnalyticsSession;
use App\Services\SettingsService;
use Illuminate\Console\Command;

class PurgeAnalytics extends Command
{
    protected $signature = 'analytics:purge';

    protected $description = 'Purge raw analytics events and sessions older than configured retention days';

    public function handle(SettingsService $settings): int
    {
        $days = max(7, (int) $settings->get('analytics', 'retention_days', 180));
        $cutoff = now('UTC')->subDays($days);

        $eventsDeleted = AnalyticsEvent::query()->where('occurred_at', '<', $cutoff)->delete();
        $sessionsDeleted = AnalyticsSession::query()->where('started_at', '<', $cutoff)->delete();

        $this->info("Purged {$eventsDeleted} event(s) and {$sessionsDeleted} session(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
