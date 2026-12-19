<?php

declare(strict_types=1);

namespace App\Services\Tiptap;

class TextExtractor
{
    /** @param array<string, mixed> $doc */
    public function extract(array $doc): string
    {
        $chunks = [];
        $this->walk($doc, $chunks);

        $text = implode(' ', $chunks);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $chunks
     */
    private function walk(array $node, array &$chunks): void
    {
        if (($node['type'] ?? null) === 'text' && isset($node['text']) && is_string($node['text'])) {
            $chunks[] = $node['text'];

            return;
        }

        if (($node['type'] ?? null) === 'figureImage') {
            $caption = $node['attrs']['caption'] ?? null;
            if (is_string($caption) && trim($caption) !== '') {
                $chunks[] = $caption;
            }
        }

        foreach ($node['content'] ?? [] as $child) {
            if (is_array($child)) {
                $this->walk($child, $chunks);
            }
        }
    }
}
