<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Models\Media;
use App\Services\Tiptap\DocumentValidator;
use App\Services\Tiptap\HtmlRenderer;
use App\Services\Tiptap\MediaReferenceExtractor;
use App\Services\Tiptap\ReadingTime;
use App\Services\Tiptap\TextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class TiptapServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_validator_rejects_javascript_link_scheme(): void
    {
        $doc = [
            'type' => 'doc',
            'attrs' => ['schemaVersion' => 1],
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Click',
                            'marks' => [
                                ['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->expectException(InvalidArgumentException::class);
        app(DocumentValidator::class)->validate($doc);
    }

    public function test_validator_enforces_alt_text_or_decorative_on_publish(): void
    {
        $media = Media::create([
            'ulid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => 'media/2026/12/test/photo.jpg',
            'filename' => 'photo.jpg',
            'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => 1024,
            'kind' => MediaKind::Image,
            'checksum_sha256' => str_repeat('a', 64),
            'processing_status' => MediaProcessingStatus::Ready,
        ]);

        $doc = [
            'type' => 'doc',
            'attrs' => ['schemaVersion' => 1],
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Hello world']]],
                ['type' => 'figureImage', 'attrs' => ['mediaId' => $media->ulid, 'alt' => '', 'decorative' => false]],
            ],
        ];

        app(DocumentValidator::class)->validate($doc, forPublish: false);

        $this->expectException(InvalidArgumentException::class);
        app(DocumentValidator::class)->validate($doc, forPublish: true);
    }

    public function test_extractors_reading_time_and_html_renderer_work_on_valid_doc(): void
    {
        $media = Media::create([
            'ulid' => (string) Str::ulid(),
            'disk' => 'public',
            'path' => 'media/2026/12/test/cover.jpg',
            'filename' => 'cover.jpg',
            'original_name' => 'cover.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => 1024,
            'kind' => MediaKind::Image,
            'checksum_sha256' => str_repeat('b', 64),
            'processing_status' => MediaProcessingStatus::Ready,
        ]);

        $doc = [
            'type' => 'doc',
            'attrs' => ['schemaVersion' => 1],
            'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'The problem']]],
                [
                    'type' => 'paragraph',
                    'content' => [
                        ['type' => 'text', 'text' => 'Newsrooms are '],
                        ['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => 'changing'],
                        ['type' => 'text', 'text' => '.'],
                    ],
                ],
                [
                    'type' => 'figureImage',
                    'attrs' => [
                        'mediaId' => $media->ulid,
                        'alt' => 'Newsroom',
                        'caption' => 'Dhaka',
                        'align' => 'wide',
                        'widthPct' => 100,
                    ],
                ],
            ],
        ];

        app(DocumentValidator::class)->validate($doc, forPublish: true);

        $text = app(TextExtractor::class)->extract($doc);
        $this->assertSame('The problem Newsrooms are changing . Dhaka', $text);
        $this->assertSame(1, app(ReadingTime::class)->minutes($text));
        $this->assertSame([$media->ulid], app(MediaReferenceExtractor::class)->extract($doc));

        $html = app(HtmlRenderer::class)->render($doc);
        $this->assertStringContainsString('<h2>The problem</h2>', $html);
        $this->assertStringContainsString('<strong>changing</strong>', $html);
        $this->assertStringContainsString('<figcaption>Dhaka</figcaption>', $html);
    }
}
