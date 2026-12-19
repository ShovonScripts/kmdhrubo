<?php

declare(strict_types=1);

namespace App\Filament\Resources\RedirectResource\Pages;

use App\Filament\Resources\RedirectResource;
use App\Models\Redirect;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    public function getSubheading(): ?string
    {
        $total = Redirect::query()->count();
        $active = Redirect::query()->where('is_active', true)->count();
        $hits = (int) Redirect::query()->sum('hits');

        return "Preserve SEO URLs and handle moved/removed paths — {$total} rules ({$active} active · {$hits} total hits).";
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Redirect'),
        ];
    }
}
