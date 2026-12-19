<?php

declare(strict_types=1);

namespace App\Filament\Resources\MenuResource\Pages;

use App\Filament\Resources\MenuResource;
use App\Models\Menu;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    public function getSubheading(): ?string
    {
        $menus = Menu::query()->count();
        $links = Menu::query()->withCount('items')->get()->sum('items_count');

        return "Manage header, footer, and legal navigation links — {$menus} menus ({$links} total links).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Menu'),
        ];
    }
}
