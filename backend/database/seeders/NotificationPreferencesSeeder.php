<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NotificationEvent;
use App\Models\NotificationPreference;
use Illuminate\Database\Seeder;

class NotificationPreferencesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (NotificationEvent::cases() as $event) {
            NotificationPreference::query()->firstOrCreate(
                ['event' => $event->value, 'channel' => 'telegram'],
                ['is_enabled' => true, 'config' => []],
            );
        }
    }
}
