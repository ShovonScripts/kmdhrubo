<?php

declare(strict_types=1);

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use App\Models\Category;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Category $record */
        $record = $this->record;

        return [
            Action::make('viewLive')
                ->label('View Live')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/blog/category/'.$record->slug, shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['categories', 'posts', 'home'])),
        ];
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['categories', 'posts', 'home']);
    }
}
