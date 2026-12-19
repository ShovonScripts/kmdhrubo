import type { TiptapNode } from './types';

export type TocItem = {
  id: string;
  text: string;
  level: number;
};

export function slugifyHeading(text: string): string {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, '')
    .replace(/\s+/g, '-')
    .replace(/-+/g, '-');
}

function extractNodeText(node: TiptapNode): string {
  if (node.type === 'text') {
    return node.text ?? '';
  }
  return (node.content ?? []).map(extractNodeText).join('');
}

export function extractToc(doc: TiptapNode | null | undefined): TocItem[] {
  if (!doc || !Array.isArray(doc.content)) {
    return [];
  }

  const items: TocItem[] = [];
  for (const node of doc.content) {
    if (node.type === 'heading') {
      const level = Number(node.attrs?.level ?? 2);
      if (level >= 2 && level <= 4) {
        const text = extractNodeText(node).trim();
        if (text) {
          items.push({ id: slugifyHeading(text), text, level });
        }
      }
    }
  }
  return items;
}
