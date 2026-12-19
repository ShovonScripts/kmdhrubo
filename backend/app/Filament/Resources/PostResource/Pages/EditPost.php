<?php

declare(strict_types=1);

namespace App\Filament\Resources\PostResource\Pages;

use App\Actions\Content\ChangeSlug;
use App\Actions\Content\SyncDerivedContent;
use App\Filament\Resources\PostResource;
use App\Models\Post;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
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
}
