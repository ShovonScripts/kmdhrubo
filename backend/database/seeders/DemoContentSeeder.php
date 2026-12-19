<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Content\PublishContent;
use App\Enums\AchievementType;
use App\Enums\CategoryScope;
use App\Enums\ContentStatus;
use App\Enums\ResearchStatus;
use App\Enums\ResearchType;
use App\Enums\TalkShowMode;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\MediaOrganization;
use App\Models\Post;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoContentSeeder extends Seeder
{
    public function run(PublishContent $publishContent): void
    {
        if (app()->isProduction()) {
            return;
        }

        $author = User::query()->first();
        if (! $author) {
            return;
        }

        $postCategory = Category::query()->where('scope', CategoryScope::Post->value)->first();

        $posts = [
            [
                'title' => 'Editorial Standards in an Era of Rapid Information',
                'subtitle' => 'Why verification, source transparency, and deliberate pacing still matter.',
                'slug' => 'editorial-standards-rapid-information',
                'excerpt' => 'An examination of newsroom verification workflows and editorial accountability in digital publishing.',
                'is_featured' => true,
                'show_toc' => true,
                'body' => 'Digital newsrooms face unprecedented pressure to publish first. Yet credibility is built on verification, primary-source documentation, and transparent corrections.',
            ],
            [
                'title' => 'Media Literacy and Public Discourse',
                'subtitle' => 'Bridging academic research and everyday journalism.',
                'slug' => 'media-literacy-public-discourse',
                'excerpt' => 'How communication research informs stronger public-interest reporting.',
                'is_featured' => true,
                'show_toc' => false,
                'body' => 'When journalists and researchers collaborate, complex structural issues become accessible without losing empirical rigor.',
            ],
        ];

        foreach ($posts as $item) {
            $post = Post::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'author_id' => $author->id,
                    'title' => $item['title'],
                    'subtitle' => $item['subtitle'],
                    'excerpt' => $item['excerpt'],
                    'is_featured' => $item['is_featured'],
                    'show_toc' => $item['show_toc'],
                    'content_json' => [
                        'type' => 'doc',
                        'attrs' => ['schemaVersion' => 1],
                        'content' => [
                            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Overview']]],
                            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item['body']]]],
                        ],
                    ],
                ],
            );

            if ($postCategory && $post->categories()->count() === 0) {
                $post->categories()->attach($postCategory->id, ['is_primary' => true]);
            }

            if ($post->status !== ContentStatus::Published) {
                $publishContent->handle($post, $author);
            }
        }

        $outlet = MediaOrganization::query()->firstOrCreate(
            ['slug' => 'the-daily-star'],
            ['name' => 'The Daily Star', 'website_url' => 'https://www.thedailystar.net'],
        );

        Publication::query()->firstOrCreate(
            ['slug' => 'public-interest-journalism-column'],
            [
                'headline' => 'The Future of Public-Interest Journalism',
                'media_organization_id' => $outlet->id,
                'published_on' => now()->subDays(14)->toDateString(),
                'description' => 'An op-ed on sustainable business models for independent journalism.',
                'original_url' => 'https://www.thedailystar.net/opinion/example-article',
                'status' => ContentStatus::Published,
                'published_at' => now()->subDays(14),
                'is_featured' => true,
            ],
        );

        TalkShow::query()->firstOrCreate(
            ['slug' => 'media-and-society-roundtable'],
            [
                'headline' => 'Media & Society: Navigating Digital Platforms',
                'subheadline' => 'A broadcast discussion on platform governance and news ecosystems.',
                'mode' => TalkShowMode::Embed,
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'program_name' => 'Evening Dialogue',
                'show_date' => now()->subDays(21)->toDateString(),
                'status' => ContentStatus::Published,
                'published_at' => now()->subDays(21),
                'is_featured' => true,
            ],
        );

        ResearchProject::query()->firstOrCreate(
            ['slug' => 'digital-news-trust-south-asia'],
            [
                'title' => 'Digital News Trust and Verification Practices in South Asia',
                'type' => ResearchType::Paper,
                'research_status' => ResearchStatus::Published,
                'venue' => 'Journal of Media Studies',
                'publication_date' => now()->subMonths(2)->toDateString(),
                'doi' => '10.1000/kmd-2026-01',
                'abstract_text' => 'An empirical study of newsroom verification workflows and audience trust.',
                'citation_text' => 'Dhrubo, K. M. (2026). Digital News Trust and Verification Practices in South Asia. Journal of Media Studies.',
                'citation_bibtex' => "@article{dhrubo2026trust,\n  author={Dhrubo, KM},\n  title={Digital News Trust and Verification Practices in South Asia},\n  journal={Journal of Media Studies},\n  year={2026}\n}",
                'status' => ContentStatus::Published,
                'published_at' => now()->subMonths(2),
                'is_featured' => true,
            ],
        );

        Achievement::query()->firstOrCreate(
            ['slug' => 'international-journalism-fellowship-2026'],
            [
                'title' => 'International Journalism & Research Fellowship',
                'type' => AchievementType::Award,
                'issuer' => 'Global Media Forum',
                'achieved_on' => now()->subMonths(3)->toDateString(),
                'description' => 'Awarded for investigative reporting and media literacy research.',
                'show_on_timeline' => true,
                'status' => ContentStatus::Published,
                'published_at' => now()->subMonths(3),
                'is_featured' => true,
            ],
        );
    }
}
