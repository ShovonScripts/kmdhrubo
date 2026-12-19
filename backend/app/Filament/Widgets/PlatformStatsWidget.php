<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ContactStatus;
use App\Models\AnalyticsSession;
use App\Models\Contact;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $publishedPosts = Post::query()->published()->count();
        $publications = Publication::query()->published()->count();
        $research = ResearchProject::query()->published()->count();
        $newContacts = Contact::query()->where('status', ContactStatus::New->value)->count();
        $visitors30d = AnalyticsSession::query()
            ->where('started_at', '>=', now('UTC')->subDays(30))
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        return [
            Stat::make('Published Articles', $publishedPosts),
            Stat::make('Publications', $publications),
            Stat::make('Research Items', $research),
            Stat::make('New Contacts', $newContacts),
            Stat::make('Visitors (30d)', $visitors30d),
        ];
    }
}
