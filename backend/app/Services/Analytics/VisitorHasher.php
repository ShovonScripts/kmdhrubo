<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\AnalyticsSalt;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class VisitorHasher
{
    public function hash(string $ip, string $userAgent, ?CarbonInterface $at = null): string
    {
        $date = ($at ?? now('UTC'))->toDateString();
        $salt = $this->getOrCreateSalt($date);
        $pepper = (string) config('app.key');

        $raw = hash_hmac('sha256', "{$ip}|{$userAgent}", "{$salt}|{$pepper}");

        return substr($raw, 0, 32);
    }

    public function getOrCreateSalt(string $utcDate): string
    {
        $record = AnalyticsSalt::query()->find($utcDate);
        if ($record) {
            return (string) $record->salt;
        }

        $salt = Str::random(48);
        AnalyticsSalt::query()->create([
            'date' => $utcDate,
            'salt' => $salt,
            'created_at' => now('UTC'),
        ]);

        return $salt;
    }

    public function purgeOldSalts(): int
    {
        $cutoff = now('UTC')->subHours(48)->toDateString();

        return AnalyticsSalt::query()->where('date', '<', $cutoff)->delete();
    }
}
