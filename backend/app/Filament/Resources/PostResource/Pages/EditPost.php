<?php

declare(strict_types=1);

namespace App\Filament\Resources\PostResource\Pages;

use App\Actions\Content\ChangeSlug;
use App\Actions\Content\SyncDerivedContent;
use App\Enums\ContentStatus;
use App\Filament\Resources\PostResource;
use App\Models\Post;
use App\Services\Frontend\RevalidationClient;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Post $record */
        $record = $this->record;

        return [
            Action::make('viewLive')
                ->label('View Live')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible($record->status === ContentStatus::Published)
                ->url(rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/').'/blog/'.$record->slug, shouldOpenInNewTab: true),
            DeleteAction::make()
                ->after(fn () => app(RevalidationClient::class)->revalidate(['posts', 'post-list', 'home', "post:{$record->slug}"])),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Post $record */
        $record = $this->getRecord();
        $newSlug = (string) ($data['slug'] ?? $record->slug);
        if ($newSlug !== $record->slug) {
            app(ChangeSlug::class)->handle($record, $newSlug);
        }

        $derived = app(SyncDerivedContent::class)->prepare($data['content_json'] ?? null, false);

        return array_merge($data, [
            'content_html' => $derived['content_html'],
            'content_text' => $derived['content_text'],
            'word_count' => $derived['word_count'],
            'reading_time_minutes' => ($data['reading_time_is_manual'] ?? false)
                ? (int) ($data['reading_time_minutes'] ?? 1)
                : $derived['reading_time_minutes'],
        ]);
    }

    protected function afterSave(): void
    {
        app(RevalidationClient::class)->revalidate(['posts', 'post-list', 'home', "post:{$this->record->slug}"]);
    }
}
