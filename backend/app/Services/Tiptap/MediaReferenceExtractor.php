<?php

declare(strict_types=1);

namespace App\Services\Tiptap;

class MediaReferenceExtractor
{
    /**
     * Extract unique media ULIDs referenced by figureImage and videoEmbed nodes.
     *
     * @param  array<string, mixed>  $doc
     * @return list<string>
     */
    public function extract(array $doc): array
    {
        $ulids = [];
        $this->walk($doc, $ulids);

        return array_values(array_unique($ulids));
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $ulids
     */
    private function walk(array $node, array &$ulids): void
    {
        $type = $node['type'] ?? null;
        if ($type === 'figureImage' || $type === 'videoEmbed') {
            $mediaId = $node['attrs']['mediaId'] ?? null;
            if (is_string($mediaId) && $mediaId !== '') {
                $ulids[] = $mediaId;
            }
            $posterId = $node['attrs']['posterMediaId'] ?? null;
            if (is_string($posterId) && $posterId !== '') {
                $ulids[] = $posterId;
            }
        }

        foreach ($node['content'] ?? [] as $child) {
            if (is_array($child)) {
                $this->walk($child, $ulids);
            }
        }
    }
}
