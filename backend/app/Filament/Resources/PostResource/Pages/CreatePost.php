<?php

declare(strict_types=1);

namespace App\Filament\Resources\PostResource\Pages;

use App\Actions\Content\SyncDerivedContent;
use App\Filament\Resources\PostResource;
use App\Services\Frontend\RevalidationClient;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = Auth::id();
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

    protected function afterCreate(): void
    {
        app(RevalidationClient::class)->revalidate(['posts', 'post-list', 'home']);
    }
}
