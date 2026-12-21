<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $header = Menu::query()->firstOrCreate(['key' => 'header'], ['name' => 'Header Navigation']);
        if ($header->items()->count() === 0) {
            $header->items()->createMany([
                ['label' => 'About', 'type' => 'internal', 'url' => '/about', 'sort_order' => 1],
                ['label' => 'Blog', 'type' => 'internal', 'url' => '/blog', 'sort_order' => 2],
                ['label' => 'Publications', 'type' => 'internal', 'url' => '/publications', 'sort_order' => 3],
                ['label' => 'Talk Shows', 'type' => 'internal', 'url' => '/talk-shows', 'sort_order' => 4],
                ['label' => 'Research', 'type' => 'internal', 'url' => '/research', 'sort_order' => 5],
                ['label' => 'Photography', 'type' => 'internal', 'url' => '/photography', 'sort_order' => 6],
                ['label' => 'Contact', 'type' => 'internal', 'url' => '/contact', 'sort_order' => 7],
            ]);
        }

        $footer = Menu::query()->firstOrCreate(['key' => 'footer'], ['name' => 'Footer Navigation']);
        if ($footer->items()->count() === 0) {
            $footer->items()->createMany([
                ['label' => 'About', 'type' => 'internal', 'url' => '/about', 'sort_order' => 1],
                ['label' => 'Blog', 'type' => 'internal', 'url' => '/blog', 'sort_order' => 2],
                ['label' => 'Research', 'type' => 'internal', 'url' => '/research', 'sort_order' => 3],
                ['label' => 'Life Events', 'type' => 'internal', 'url' => '/life-events', 'sort_order' => 4],
                ['label' => 'Achievements', 'type' => 'internal', 'url' => '/achievements', 'sort_order' => 5],
                ['label' => 'Contact', 'type' => 'internal', 'url' => '/contact', 'sort_order' => 6],
            ]);
        }

        $legal = Menu::query()->firstOrCreate(['key' => 'footer_legal'], ['name' => 'Footer Legal']);
        if ($legal->items()->count() === 0) {
            $legal->items()->createMany([
                ['label' => 'Privacy', 'type' => 'internal', 'url' => '/privacy', 'sort_order' => 1],
                ['label' => 'Terms', 'type' => 'internal', 'url' => '/terms', 'sort_order' => 2],
                ['label' => 'RSS', 'type' => 'internal', 'url' => '/rss.xml', 'sort_order' => 3],
            ]);
        }
    }
}
