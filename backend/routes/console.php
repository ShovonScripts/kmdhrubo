<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('content:publish-due')->everyMinute()->withoutOverlapping();
Schedule::command('analytics:rollup')->hourlyAt(5)->withoutOverlapping();
Schedule::command('analytics:rollup --day')->dailyAt('00:20')->withoutOverlapping();
Schedule::command('analytics:rotate-salt')->dailyAt('00:00')->withoutOverlapping();
Schedule::command('analytics:purge')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('telegram:report')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('telegram:report --weekly')->weeklyOn(1, '08:00')->withoutOverlapping();
