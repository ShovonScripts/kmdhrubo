<?php

declare(strict_types=1);

namespace App\Services\Tiptap;

use App\Models\Media;
use Illuminate\Support\Collection;

class HtmlRenderer
{
    /** @param array<string, mixed> $doc */
    public function render(array $doc): string
    {
        $mediaUlids = app(MediaReferenceExtractor::class)->extract($doc);
        $mediaMap = $mediaUlids !== []
            ? Media::query()->whereIn('ulid', $mediaUlids)->get()->keyBy('ulid')
            : collect();

        return $this->renderChildren($doc['content'] ?? [], $mediaMap);
    }

    /**
     * @param  array<int, mixed>  $children
     * @param  Collection<string, Media>  $mediaMap
     */
    private function renderChildren(array $children, $mediaMap): string
    {
        $out = '';
        foreach ($children as $child) {
            if (is_array($child)) {
                $out .= $this->renderNode($child, $mediaMap);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  Collection<string, Media>  $mediaMap
     */
    private function renderNode(array $node, $mediaMap): string
    {
        $type = $node['type'] ?? '';
        $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];
        $content = is_array($node['content'] ?? null) ? $node['content'] : [];
        $inner = $this->renderChildren($content, $mediaMap);

        return match ($type) {
            'paragraph' => '<p>'.$inner.'</p>',
            'heading' => sprintf('<h%d>%s</h%d>', min(6, max(1, (int) ($attrs['level'] ?? 2))), $inner, min(6, max(1, (int) ($attrs['level'] ?? 2)))),
            'bulletList' => '<ul>'.$inner.'</ul>',
            'orderedList' => '<ol>'.$inner.'</ol>',
            'listItem' => '<li>'.$inner.'</li>',
            'blockquote' => '<blockquote>'.$inner.'</blockquote>',
            'codeBlock' => '<pre><code>'.$inner.'</code></pre>',
            'horizontalRule' => '<hr />',
            'hardBreak' => '<br />',
            'table' => '<table>'.$inner.'</table>',
            'tableRow' => '<tr>'.$inner.'</tr>',
            'tableHeader' => '<th>'.$inner.'</th>',
            'tableCell' => '<td>'.$inner.'</td>',
            'figureImage' => $this->renderFigure($attrs, $mediaMap),
            'youtubeEmbed' => $this->renderYoutube($attrs),
            'linkEmbed' => $this->renderLinkCard($attrs),
            'text' => $this->renderText($node),
            default => '',
        };
    }

    /** @param array<string, mixed> $node */
    private function renderText(array $node): string
    {
        $text = e((string) ($node['text'] ?? ''));
        $marks = is_array($node['marks'] ?? null) ? $node['marks'] : [];

        foreach ($marks as $mark) {
            if (! is_array($mark)) {
                continue;
            }
            $type = $mark['type'] ?? '';
            $attrs = is_array($mark['attrs'] ?? null) ? $mark['attrs'] : [];

            $text = match ($type) {
                'bold' => '<strong>'.$text.'</strong>',
                'italic' => '<em>'.$text.'</em>',
                'underline' => '<u>'.$text.'</u>',
                'strike' => '<s>'.$text.'</s>',
                'code' => '<code>'.$text.'</code>',
                'highlight' => '<mark>'.$text.'</mark>',
                'link' => sprintf(
                    '<a href="%s" rel="noopener noreferrer">%s</a>',
                    e((string) ($attrs['href'] ?? '#')),
                    $text
                ),
                default => $text,
            };
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  Collection<string, Media>  $mediaMap
     */
    private function renderFigure(array $attrs, $mediaMap): string
    {
        $mediaId = (string) ($attrs['mediaId'] ?? '');
        /** @var Media|null $media */
        $media = $mediaMap->get($mediaId);
        if (! $media) {
            return '';
        }

        $alt = (bool) ($attrs['decorative'] ?? false) ? '' : e((string) ($attrs['alt'] ?? $media->alt_text ?? ''));
        $caption = (string) ($attrs['caption'] ?? '');
        $img = sprintf('<img src="%s" alt="%s" />', e($media->url()), $alt);

        if ($caption !== '') {
            return '<figure>'.$img.'<figcaption>'.e($caption).'</figcaption></figure>';
        }

        return '<figure>'.$img.'</figure>';
    }

    /** @param array<string, mixed> $attrs */
    private function renderYoutube(array $attrs): string
    {
        $videoId = (string) ($attrs['videoId'] ?? '');
        if ($videoId === '') {
            return '';
        }

        return sprintf(
            '<p><a href="https://www.youtube.com/watch?v=%s" rel="noopener noreferrer">Watch on YouTube</a></p>',
            e($videoId)
        );
    }

    /** @param array<string, mixed> $attrs */
    private function renderLinkCard(array $attrs): string
    {
        $url = (string) ($attrs['url'] ?? '');
        $title = (string) ($attrs['title'] ?? $url);
        if ($url === '') {
            return '';
        }

        return sprintf('<p><a href="%s" rel="noopener noreferrer">%s</a></p>', e($url), e($title));
    }
}
