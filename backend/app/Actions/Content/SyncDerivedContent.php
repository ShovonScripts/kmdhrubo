<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Models\Media;
use App\Services\Tiptap\DocumentValidator;
use App\Services\Tiptap\HtmlRenderer;
use App\Services\Tiptap\MediaReferenceExtractor;
use App\Services\Tiptap\ReadingTime;
use App\Services\Tiptap\TextExtractor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SyncDerivedContent
{
    public function __construct(
        private readonly DocumentValidator $validator,
        private readonly HtmlRenderer $htmlRenderer,
        private readonly TextExtractor $textExtractor,
        private readonly ReadingTime $readingTime,
        private readonly MediaReferenceExtractor $mediaExtractor,
    ) {}

    /**
     * @param  array<string, mixed>|null  $contentJson
     * @return array{content_html: string|null, content_text: string|null, word_count: int, reading_time_minutes: int}
     */
    public function prepare(?array $contentJson, bool $forPublish = false): array
    {
        if ($contentJson === null) {
            if ($forPublish) {
                $this->validator->validate([], true);
            }

            return [
                'content_html' => null,
                'content_text' => null,
                'word_count' => 0,
                'reading_time_minutes' => 1,
            ];
        }

        $this->validator->validate($contentJson, $forPublish);

        $html = $this->htmlRenderer->render($contentJson);
        $text = $this->textExtractor->extract($contentJson);
        $words = $this->readingTime->wordCount($text);
        $minutes = $this->readingTime->minutes($text);

        return [
            'content_html' => $html,
            'content_text' => $text,
            'word_count' => $words,
            'reading_time_minutes' => $minutes,
        ];
    }

    /** @param array<string, mixed>|null $contentJson */
    public function syncInlineMedia(Model $model, string $morphType, ?array $contentJson): void
    {
        $ulids = $contentJson ? $this->mediaExtractor->extract($contentJson) : [];

        DB::table('mediables')
            ->where('mediable_type', $morphType)
            ->where('mediable_id', $model->getKey())
            ->where('collection', 'inline')
            ->delete();

        if ($ulids === []) {
            return;
        }

        $mediaIds = Media::query()->whereIn('ulid', $ulids)->pluck('id')->all();
        $rows = [];
        foreach (array_values($mediaIds) as $index => $mediaId) {
            $rows[] = [
                'media_id' => $mediaId,
                'mediable_type' => $morphType,
                'mediable_id' => $model->getKey(),
                'collection' => 'inline',
                'sort_order' => $index,
            ];
        }

        if ($rows !== []) {
            DB::table('mediables')->insert($rows);
        }
    }
}
