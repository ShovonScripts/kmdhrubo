<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CategoryScope;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $starters = [
            CategoryScope::Post->value => ['Journalism', 'Essays', 'Media & Society', 'Academia'],
            CategoryScope::TalkShow->value => ['Current Affairs', 'Media', 'Policy'],
            CategoryScope::Publication->value => ['Opinion', 'Investigation', 'Feature'],
            CategoryScope::Research->value => ['Communication', 'Digital Media', 'Governance'],
            CategoryScope::Photo->value => ['Documentary', 'Street', 'Portraits'],
            CategoryScope::Achievement->value => ['Fellowships', 'Awards', 'Academic'],
        ];

        foreach ($starters as $scope => $names) {
            foreach ($names as $index => $name) {
                Category::query()->firstOrCreate(
                    ['scope' => $scope, 'slug' => Str::slug($name)],
                    ['name' => $name, 'sort_order' => $index + 1],
                );
            }
        }
    }
}
