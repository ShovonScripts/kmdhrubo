<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ContentStatus;
use App\Models\Achievement;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Filament\Widgets\ChartWidget;

class ContentBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 3;

    public ?string $filter = 'published';

    protected ?string $heading = 'Content Portfolio Mix';

    protected ?string $maxHeight = '250px';

    protected function getFilters(): ?array
    {
        return [
            'published' => 'Published',
            'drafts' => 'Drafts & Scheduled',
            'all' => 'All Content',
        ];
    }

    public function getDescription(): ?string
    {
        $counts = $this->resolveCounts();
        $total = array_sum($counts);
        $label = match ($this->filter) {
            'drafts' => 'draft & scheduled items',
            'all' => 'total items across 6 modules',
            default => 'published items across 6 modules',
        };

        return number_format($total)." {$label}";
    }

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'data' => $this->resolveCounts(),
                    'backgroundColor' => [
                        '#171717',
                        '#404040',
                        '#636363',
                        '#858585',
                        '#a8a8a8',
                        '#d4d4d4',
                    ],
                    'borderWidth' => 0,
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => ['Articles', 'Publications', 'Talk Shows', 'Research', 'Photos', 'Achievements'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'cutout' => '68%',
            'plugins' => [
                'legend' => [
                    'position' => 'right',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 8,
                        'padding' => 14,
                    ],
                ],
            ],
        ];
    }

    /** @return list<int> */
    private function resolveCounts(): array
    {
        $models = [
            Post::class,
            Publication::class,
            TalkShow::class,
            ResearchProject::class,
            Photo::class,
            Achievement::class,
        ];

        $counts = [];
        foreach ($models as $modelClass) {
            $query = $modelClass::query();
            if ($this->filter === 'drafts') {
                $query->whereIn('status', [ContentStatus::Draft->value, ContentStatus::Scheduled->value]);
            } elseif ($this->filter !== 'all') {
                $query->published();
            }
            $counts[] = $query->count();
        }

        return $counts;
    }
}
