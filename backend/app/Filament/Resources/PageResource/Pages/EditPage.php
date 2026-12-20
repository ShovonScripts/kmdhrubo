<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages;

use App\Actions\Content\SyncDerivedContent;
use App\Enums\ContentStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Page $record */
        $record = $this->record;
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');
        $path = $record->slug === 'home' ? '/' : "/{$record->slug}";

        return [
            Action::make('preview_live')
                ->label('View Live Page')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible($record->status === ContentStatus::Published)
                ->url("{$frontendUrl}{$path}", shouldOpenInNewTab: true),
            DeleteAction::make()
                ->hidden(fn (): bool => (bool) $record->is_system)
                ->after(fn () => app(RevalidationClient::class)->revalidate([
                    'home',
                    "page:{$record->slug}",
                ])),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $derived = app(SyncDerivedContent::class)->prepare($data['content_json'] ?? null, false);

        return array_merge($data, [
            'content_html' => $derived['content_html'],
            'content_text' => $derived['content_text'],
        ]);
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate([
            'home',
            "page:{$this->record->slug}",
        ]);
    }
}
