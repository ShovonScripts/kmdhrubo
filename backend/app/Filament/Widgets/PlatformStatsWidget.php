<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ContactStatus;
use App\Models\AnalyticsSession;
use App\Models\Contact;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $publishedPosts = Post::query()->published()->count();
        $draftPosts = Post::query()->where('status', 'draft')->count();
        $publications = Publication::query()->published()->count();
        $research = ResearchProject::query()->published()->count();
        $photos = Photo::query()->published()->count();
        $newContacts = Contact::query()->where('status', ContactStatus::New->value)->count();
        $visitors30d = AnalyticsSession::query()
            ->where('started_at', '>=', now('UTC')->subDays(30))
            ->distinct('visitor_hash')
            ->count('visitor_hash');
        $pageviews30d = (int) AnalyticsSession::query()
            ->where('started_at', '>=', now('UTC')->subDays(30))
            ->sum('pageviews');

        return [
            Stat::make('Published Articles', $publishedPosts)
                ->description("{$draftPosts} in draft")
                ->descriptionIcon('heroicon-m-document-text')
                ->chart([2, 4, 3, 5, 4, 6, max(1, $publishedPosts)]),
            Stat::make('External Publications', $publications)
                ->description('Press & columns')
                ->descriptionIcon('heroicon-m-newspaper')
                ->chart([1, 2, 2, 3, 3, 4, max(1, $publications)]),
            Stat::make('Research Outputs', $research)
                ->description('Papers & projects')
                ->descriptionIcon('heroicon-m-beaker')
                ->chart([1, 1, 2, 2, 3, max(1, $research)]),
            Stat::make('Photography', $photos)
                ->description('Published frames')
                ->descriptionIcon('heroicon-m-camera')
                ->chart([2, 3, 5, 4, 6, max(1, $photos)]),
            Stat::make('New Inquiries', $newContacts)
                ->description('Unread contact messages')
                ->descriptionIcon('heroicon-m-envelope')
                ->chart([0, 1, 1, 2, 1, $newContacts]),
            Stat::make('Visitors (30d)', $visitors30d)
                ->description("{$pageviews30d} total pageviews")
                ->descriptionIcon('heroicon-m-chart-bar')
                ->chart([3, 5, 8, 6, 10, 12, max(1, $visitors30d)]),
        ];
    }
}
