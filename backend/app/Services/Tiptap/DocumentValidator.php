<?php

declare(strict_types=1);

namespace App\Services\Tiptap;

use App\Enums\MediaKind;
use App\Models\Media;
use InvalidArgumentException;

class DocumentValidator
{
    /** @var array<string, mixed> */
    private array $schema;

    private int $nodeCount = 0;

    private bool $hasText = false;

    public function __construct()
    {
        $raw = file_get_contents(resource_path('js/editor/schema/editor-schema.v1.json'));
        if (! is_string($raw)) {
            throw new InvalidArgumentException('Tiptap schema file missing.');
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->schema = $decoded;
    }

    /**
     * Validate a ProseMirror/Tiptap JSON document.
     *
     * @param  array<string, mixed>  $doc
     */
    public function validate(array $doc, bool $forPublish = false): void
    {
        $encoded = json_encode($doc);
        if (! is_string($encoded)) {
            throw new InvalidArgumentException('Document cannot be JSON encoded.');
        }

        $maxBytes = (int) ($this->schema['limits']['maxBytes'] ?? 2097152);
        if (strlen($encoded) > $maxBytes) {
            throw new InvalidArgumentException('Document exceeds maximum allowed size of 2 MB.');
        }

        if (($doc['type'] ?? null) !== 'doc') {
            throw new InvalidArgumentException('Root node must have type "doc".');
        }

        $this->nodeCount = 0;
        $this->hasText = false;

        $this->validateNode($doc, 0, $forPublish);

        if ($forPublish && ! $this->hasText) {
            throw new InvalidArgumentException('Published document must contain at least one text node.');
        }
    }

    /** @param array<string, mixed> $node */
    private function validateNode(array $node, int $depth, bool $forPublish): void
    {
        $maxDepth = (int) ($this->schema['limits']['maxDepth'] ?? 20);
        if ($depth > $maxDepth) {
            throw new InvalidArgumentException("Document exceeds maximum nesting depth of {$maxDepth}.");
        }

        $this->nodeCount++;
        $maxNodes = (int) ($this->schema['limits']['maxNodes'] ?? 20000);
        if ($this->nodeCount > $maxNodes) {
            throw new InvalidArgumentException("Document exceeds maximum node count of {$maxNodes}.");
        }

        $type = $node['type'] ?? null;
        if (! is_string($type) || ! isset($this->schema['nodes'][$type])) {
            throw new InvalidArgumentException('Disallowed node type: '.(is_string($type) ? $type : 'unknown'));
        }

        $attrs = $node['attrs'] ?? [];
        if (! is_array($attrs)) {
            throw new InvalidArgumentException("Invalid attrs for node {$type}.");
        }

        $this->validateNodeAttrs($type, $attrs, $forPublish);

        if ($type === 'text') {
            $text = $node['text'] ?? '';
            if (is_string($text) && trim($text) !== '') {
                $this->hasText = true;
            }
            $this->validateMarks($node['marks'] ?? []);

            return;
        }

        if ($type === 'table') {
            $this->validateTableDimensions($node);
        }

        $content = $node['content'] ?? [];
        if (! is_array($content)) {
            throw new InvalidArgumentException("Invalid content array for node {$type}.");
        }

        foreach ($content as $child) {
            if (! is_array($child)) {
                throw new InvalidArgumentException("Invalid child node in {$type}.");
            }
            $this->validateNode($child, $depth + 1, $forPublish);
        }
    }

    /** @param array<string, mixed> $attrs */
    private function validateNodeAttrs(string $type, array $attrs, bool $forPublish): void
    {
        $allowedAttrs = $this->schema['nodes'][$type]['attrs'] ?? [];
        foreach (array_keys($attrs) as $key) {
            if (! in_array($key, $allowedAttrs, true)) {
                throw new InvalidArgumentException("Disallowed attribute '{$key}' on node '{$type}'.");
            }
        }

        if (isset($attrs['textAlign'])) {
            $aligns = $this->schema['textAligns'] ?? [];
            if (! in_array($attrs['textAlign'], $aligns, true)) {
                throw new InvalidArgumentException('Invalid textAlign value.');
            }
        }

        if ($type === 'heading') {
            $level = $attrs['level'] ?? null;
            if (! is_int($level) || $level < 1 || $level > 6) {
                throw new InvalidArgumentException('Heading level must be between 1 and 6.');
            }
        }

        if ($type === 'figureImage') {
            $this->validateFigureImage($attrs, $forPublish);
        }

        if ($type === 'youtubeEmbed') {
            $videoId = $attrs['videoId'] ?? '';
            if (! is_string($videoId) || ! preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)) {
                throw new InvalidArgumentException('Invalid YouTube videoId.');
            }
        }

        if ($type === 'linkEmbed') {
            $url = $attrs['url'] ?? '';
            if (! is_string($url) || ! str_starts_with($url, 'https://') || ! filter_var($url, FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException('linkEmbed url must be a valid https URL.');
            }
        }
    }

    /** @param array<string, mixed> $attrs */
    private function validateFigureImage(array $attrs, bool $forPublish): void
    {
        $mediaId = $attrs['mediaId'] ?? '';
        if (! is_string($mediaId) || strlen($mediaId) !== 26) {
            throw new InvalidArgumentException('figureImage requires a valid mediaId ULID.');
        }

        $media = Media::query()->where('ulid', $mediaId)->first();
        if (! $media || $media->kind !== MediaKind::Image) {
            throw new InvalidArgumentException("Referenced image media '{$mediaId}' does not exist or is not an image.");
        }

        if (isset($attrs['link']) && is_string($attrs['link']) && $attrs['link'] !== '') {
            $this->assertSafeUrl($attrs['link']);
        }

        if (isset($attrs['align']) && ! in_array($attrs['align'], $this->schema['nodes']['figureImage']['aligns'], true)) {
            throw new InvalidArgumentException('Invalid figureImage alignment.');
        }

        if (isset($attrs['widthPct']) && ! in_array($attrs['widthPct'], $this->schema['nodes']['figureImage']['widthPcts'], true)) {
            throw new InvalidArgumentException('Invalid figureImage widthPct.');
        }

        if ($forPublish) {
            $alt = trim((string) ($attrs['alt'] ?? ''));
            $decorative = (bool) ($attrs['decorative'] ?? false);
            if ($alt === '' && ! $decorative) {
                throw new InvalidArgumentException('Images must have alt text or be marked decorative before publishing.');
            }
        }
    }

    private function validateMarks(mixed $marks): void
    {
        if (! is_array($marks)) {
            throw new InvalidArgumentException('Invalid marks array.');
        }

        foreach ($marks as $mark) {
            if (! is_array($mark)) {
                throw new InvalidArgumentException('Invalid mark entry.');
            }

            $type = $mark['type'] ?? null;
            if (! is_string($type) || ! isset($this->schema['marks'][$type])) {
                throw new InvalidArgumentException('Disallowed mark type: '.(is_string($type) ? $type : 'unknown'));
            }

            $attrs = $mark['attrs'] ?? [];
            if (! is_array($attrs)) {
                throw new InvalidArgumentException("Invalid attrs for mark {$type}.");
            }

            if ($type === 'link') {
                $href = $attrs['href'] ?? '';
                if (! is_string($href) || $href === '') {
                    throw new InvalidArgumentException('Link mark requires an href.');
                }
                $this->assertSafeUrl($href);
            }

            if ($type === 'textStyle' && isset($attrs['color'])) {
                $allowed = $this->schema['marks']['textStyle']['colors'] ?? [];
                if (! in_array($attrs['color'], $allowed, true)) {
                    throw new InvalidArgumentException('Disallowed textStyle color token.');
                }
            }

            if ($type === 'highlight' && isset($attrs['color'])) {
                $allowed = $this->schema['marks']['highlight']['colors'] ?? [];
                if (! in_array($attrs['color'], $allowed, true)) {
                    throw new InvalidArgumentException('Disallowed highlight color token.');
                }
            }
        }
    }

    /** @param array<string, mixed> $table */
    private function validateTableDimensions(array $table): void
    {
        $rows = $table['content'] ?? [];
        if (! is_array($rows)) {
            return;
        }

        $maxRows = (int) ($this->schema['limits']['maxTableRows'] ?? 20);
        $maxCols = (int) ($this->schema['limits']['maxTableCols'] ?? 20);

        if (count($rows) > $maxRows) {
            throw new InvalidArgumentException("Table cannot exceed {$maxRows} rows.");
        }

        foreach ($rows as $row) {
            if (is_array($row) && isset($row['content']) && is_array($row['content']) && count($row['content']) > $maxCols) {
                throw new InvalidArgumentException("Table cannot exceed {$maxCols} columns.");
            }
        }
    }

    private function assertSafeUrl(string $url): void
    {
        $trimmed = trim($url);
        if (str_starts_with($trimmed, '/')) {
            return;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $allowed = $this->schema['allowedLinkSchemes'] ?? ['http', 'https', 'mailto', 'tel'];
        if ($scheme === '' || ! in_array($scheme, $allowed, true)) {
            throw new InvalidArgumentException("Unsafe or disallowed URL scheme: {$scheme}");
        }
    }
}
