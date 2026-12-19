<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Analytics\RollupDaily;
use Illuminate\Console\Command;

class RollupAnalytics extends Command
{
    protected $signature = 'analytics:rollup {--day : Roll up yesterday UTC instead of today}';

    protected $description = 'Aggregate analytics sessions into daily summaries';

    public function handle(RollupDaily $rollup): int
    {
        $date = $this->option('day')
            ? now('UTC')->subDay()->toDateString()
            : now('UTC')->toDateString();

        $summary = $rollup->handle($date);
        $this->info("Rolled up {$date}: {$summary->visitors} visitors, {$summary->pageviews} pageviews.");

        return self::SUCCESS;
    }
}
