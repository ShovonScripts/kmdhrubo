<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Analytics\VisitorHasher;
use Illuminate\Console\Command;

class RotateAnalyticsSalt extends Command
{
    protected $signature = 'analytics:rotate-salt';

    protected $description = 'Generate today UTC analytics salt and purge salts older than 48h';

    public function handle(VisitorHasher $hasher): int
    {
        $today = now('UTC')->toDateString();
        $hasher->getOrCreateSalt($today);
        $purged = $hasher->purgeOldSalts();

        $this->info("Analytics salt ready for {$today}; purged {$purged} expired salt(s).");

        return self::SUCCESS;
    }
}
