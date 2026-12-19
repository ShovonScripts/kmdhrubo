<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationEvent;
use App\Models\AnalyticsDailySummary;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Console\Command;

class SendDigest extends Command
{
    protected $signature = 'telegram:report {--weekly : Send 7-day weekly digest instead of daily}';

    protected $description = 'Send daily or weekly analytics digest to Telegram';

    public function handle(TelegramNotifier $notifier): int
    {
        $isWeekly = (bool) $this->option('weekly');
        $days = $isWeekly ? 7 : 1;
        $from = now('UTC')->subDays($days)->toDateString();
        $to = now('UTC')->subDay()->toDateString();

        $summaries = AnalyticsDailySummary::query()
            ->whereBetween('date', [$from, $to])
            ->get();

        $visitors = $summaries->sum('visitors');
        $pageviews = $summaries->sum('pageviews');
        $title = $isWeekly ? 'Weekly Analytics Report' : 'Daily Analytics Report';

        $text = sprintf(
            "<b>%s</b> (%s to %s)\nVisitors: %d\nPageviews: %d",
            $title,
            $from,
            $to,
            $visitors,
            $pageviews,
        );

        $notifier->notify(
            $isWeekly ? NotificationEvent::WeeklyReport : NotificationEvent::DailyReport,
            $text,
            ['visitors' => $visitors, 'pageviews' => $pageviews],
        );

        $this->info("{$title} queued.");

        return self::SUCCESS;
    }
}
