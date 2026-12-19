<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $home = Page::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Home',
                'template' => 'home',
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'is_system' => true,
                'show_in_search' => false,
            ],
        );

        if ($home->sections()->count() === 0) {
            $home->sections()->createMany([
                [
                    'type' => 'hero',
                    'title' => null,
                    'eyebrow' => 'KM Dhrubo',
                    'description' => 'Journalist, researcher, author, talk-show host and photographer.',
                    'config' => [
                        'preset' => 'editorial-glass',
                        'headline' => 'KM Dhrubo',
                        'intro' => 'Journalist, researcher, author, talk-show host and photographer.',
                        'cta_primary' => ['label' => 'Read the work', 'url' => '/blog'],
                        'cta_secondary' => ['label' => 'Get in touch', 'url' => '/contact'],
                    ],
                    'is_enabled' => true,
                    'sort_order' => 1,
                ],
                [
                    'type' => 'featured_posts',
                    'eyebrow' => 'Selected Writing',
                    'title' => 'Featured Articles',
                    'config' => ['mode' => 'auto', 'limit' => 3],
                    'is_enabled' => true,
                    'sort_order' => 2,
                ],
                [
                    'type' => 'latest_posts',
                    'eyebrow' => 'Latest',
                    'title' => 'Recent Articles',
                    'config' => ['mode' => 'auto', 'limit' => 6],
                    'is_enabled' => true,
                    'sort_order' => 3,
                ],
            ]);
        }

        foreach ([
            ['slug' => 'privacy', 'title' => 'Privacy Policy'],
            ['slug' => 'terms', 'title' => 'Terms of Use'],
        ] as $legal) {
            Page::query()->firstOrCreate(
                ['slug' => $legal['slug']],
                [
                    'title' => $legal['title'],
                    'template' => 'default',
                    'status' => ContentStatus::Published,
                    'published_at' => now(),
                    'is_system' => true,
                    'show_in_search' => true,
                    'content_json' => [
                        'type' => 'doc',
                        'attrs' => ['schemaVersion' => 1],
                        'content' => [
                            [
                                'type' => 'paragraph',
                                'content' => [
                                    ['type' => 'text', 'text' => "[PLACEHOLDER] {$legal['title']} content."],
                                ],
                            ],
                        ],
                    ],
                    'content_html' => "<p>[PLACEHOLDER] {$legal['title']} content.</p>",
                    'content_text' => "[PLACEHOLDER] {$legal['title']} content.",
                ],
            );
        }
    }
}
