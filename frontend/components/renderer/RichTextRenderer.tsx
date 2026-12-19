import Link from 'next/link';
import type { ReactNode } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { YoutubeFacade } from '@/components/media/YoutubeFacade';
import type { MediaDto } from '@/lib/api/schemas';
import { slugifyHeading } from '@/lib/richtext/toc';
import type { TiptapMark, TiptapNode } from '@/lib/richtext/types';

type Props = {
  content: Record<string, unknown> | null | undefined;
  mediaMap?: Record<string, MediaDto>;
  className?: string;
};

function isSafeHref(href: string): boolean {
  if (href.startsWith('/')) return true;
  try {
    const parsed = new URL(href);
    return ['http:', 'https:', 'mailto:', 'tel:'].includes(parsed.protocol);
  } catch {
    return false;
  }
}

function applyMarks(text: string, marks: TiptapMark[] | undefined, key: string): ReactNode {
  if (!marks || marks.length === 0) {
    return text;
  }

  let node: ReactNode = text;
  for (let i = 0; i < marks.length; i++) {
    const mark = marks[i];
    if (!mark) continue;

    switch (mark.type) {
      case 'bold':
        node = <strong key={`${key}-b-${i}`}>{node}</strong>;
        break;
      case 'italic':
        node = <em key={`${key}-i-${i}`}>{node}</em>;
        break;
      case 'underline':
        node = <u key={`${key}-u-${i}`}>{node}</u>;
        break;
      case 'strike':
        node = <s key={`${key}-s-${i}`}>{node}</s>;
        break;
      case 'code':
        node = <code key={`${key}-c-${i}`}>{node}</code>;
        break;
      case 'highlight':
        node = <mark key={`${key}-h-${i}`}>{node}</mark>;
        break;
      case 'link': {
        const href = String(mark.attrs?.href ?? '');
        if (!isSafeHref(href)) break;
        const isExternal = href.startsWith('http://') || href.startsWith('https://');
        node = isExternal ? (
          <a
            key={`${key}-l-${i}`}
            href={href}
            target="_blank"
            rel="noopener noreferrer"
          >
            {node}
          </a>
        ) : (
          <Link key={`${key}-l-${i}`} href={href}>
            {node}
          </Link>
        );
        break;
      }
      default:
        break;
    }
  }
  return node;
}

function getNodeText(node: TiptapNode): string {
  if (node.type === 'text') return node.text ?? '';
  return (node.content ?? []).map(getNodeText).join('');
}

function renderNode(
  node: TiptapNode,
  mediaMap: Record<string, MediaDto>,
  key: string,
): ReactNode {
  const children = (node.content ?? []).map((child, idx) =>
    renderNode(child, mediaMap, `${key}-${idx}`),
  );

  switch (node.type) {
    case 'doc':
      return <>{children}</>;
    case 'paragraph':
      return <p key={key}>{children}</p>;
    case 'heading': {
      const level = Math.min(6, Math.max(1, Number(node.attrs?.level ?? 2)));
      const id = slugifyHeading(getNodeText(node));
      const Tag = `h${level}` as 'h1' | 'h2' | 'h3' | 'h4' | 'h5' | 'h6';
      return (
        <Tag key={key} id={id || undefined}>
          {children}
        </Tag>
      );
    }
    case 'bulletList':
      return <ul key={key}>{children}</ul>;
    case 'orderedList':
      return (
        <ol key={key} start={typeof node.attrs?.start === 'number' ? node.attrs.start : undefined}>
          {children}
        </ol>
      );
    case 'listItem':
      return <li key={key}>{children}</li>;
    case 'blockquote':
      return <blockquote key={key}>{children}</blockquote>;
    case 'codeBlock':
      return (
        <pre key={key}>
          <code>{children}</code>
        </pre>
      );
    case 'horizontalRule':
      return <hr key={key} />;
    case 'hardBreak':
      return <br key={key} />;
    case 'table':
      return (
        <div key={key} className="overflow-x-auto">
          <table>
            <tbody>{children}</tbody>
          </table>
        </div>
      );
    case 'tableRow':
      return <tr key={key}>{children}</tr>;
    case 'tableHeader':
      return (
        <th key={key} scope="col">
          {children}
        </th>
      );
    case 'tableCell':
      return <td key={key}>{children}</td>;
    case 'figureImage': {
      const mediaId = String(node.attrs?.mediaId ?? '');
      const media = mediaMap[mediaId];
      if (!media) return null;
      const decorative = Boolean(node.attrs?.decorative);
      const alt = decorative ? '' : String(node.attrs?.alt ?? media.alt ?? '');
      const caption = typeof node.attrs?.caption === 'string' ? node.attrs.caption : '';
      const credit = typeof node.attrs?.credit === 'string' ? node.attrs.credit : '';

      return (
        <figure key={key} className="my-8">
          <ResponsiveImage media={media} alt={alt} />
          {caption || credit ? (
            <figcaption className="mt-2 font-sans text-[13px] leading-[1.45] text-fg-muted">
              {caption}
              {credit ? <span className="ml-2 uppercase tracking-wider text-[11px]">{credit}</span> : null}
            </figcaption>
          ) : null}
        </figure>
      );
    }
    case 'youtubeEmbed': {
      const videoId = String(node.attrs?.videoId ?? '');
      if (!videoId) return null;
      return (
        <YoutubeFacade
          key={key}
          videoId={videoId}
          start={typeof node.attrs?.start === 'number' ? node.attrs.start : 0}
          caption={typeof node.attrs?.caption === 'string' ? node.attrs.caption : undefined}
        />
      );
    }
    case 'linkEmbed': {
      const url = String(node.attrs?.url ?? '');
      if (!isSafeHref(url)) return null;
      const title = String(node.attrs?.title ?? url);
      return (
        <p key={key} className="border border-border bg-surface px-4 py-3 font-sans text-sm">
          <a href={url} target="_blank" rel="noopener noreferrer">
            {title} ↗
          </a>
        </p>
      );
    }
    case 'text':
      return applyMarks(node.text ?? '', node.marks, key);
    default:
      return null;
  }
}

export function RichTextRenderer({
  content,
  mediaMap = {},
  className = 'prose-editorial',
}: Props) {
  if (!content || content.type !== 'doc') {
    return null;
  }

  return (
    <div className={className}>
      {renderNode(content as unknown as TiptapNode, mediaMap, 'doc')}
    </div>
  );
}
