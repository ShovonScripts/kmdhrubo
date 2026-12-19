<?php

declare(strict_types=1);

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use App\Models\Category;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    public function getSubheading(): ?string
    {
        $total = Category::query()->count();
        $scopes = Category::query()->distinct('scope')->count('scope');

        return "Scoped taxonomy categories across your site — {$total} categories across {$scopes} scopes.";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Category'),
        ];
    }
}
