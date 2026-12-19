import { z } from 'zod';
import { apiGet } from '@/lib/api/client';
import { publicEnv } from '@/lib/env';

const FeedItemSchema = z.object({
  title: z.string(),
  url: z.string(),
  excerpt: z.string().nullable().optional(),
  content_html: z.string().nullable().optional(),
  published_at: z.string().nullable().optional(),
  author: z.string().optional(),
});

function escapeXml(str: string): string {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;');
}

export async function GET() {
  const siteUrl = publicEnv.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');
  let items: z.infer<typeof FeedItemSchema>[] = [];

  try {
    items = await apiGet('/feed', {
      schema: z.array(FeedItemSchema),
      tags: ['posts', 'sitemap'],
      revalidate: 3600,
    });
  } catch {
    items = [];
  }

  const xmlItems = items
    .map((item) => {
      const pubDate = item.published_at
        ? new Date(item.published_at).toUTCString()
        : new Date().toUTCString();
      return `<item>
      <title>${escapeXml(item.title)}</title>
      <link>${escapeXml(item.url)}</link>
      <guid>${escapeXml(item.url)}</guid>
      <pubDate>${escapeXml(pubDate)}</pubDate>
      <description>${escapeXml(item.excerpt ?? '')}</description>
    </item>`;
    })
    .join('\n');

  const rss = `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>KM Dhrubo</title>
    <link>${escapeXml(siteUrl)}</link>
    <description>Articles and essays by KM Dhrubo</description>
    <language>en</language>
    ${xmlItems}
  </channel>
</rss>`;

  return new Response(rss, {
    headers: {
      'Content-Type': 'application/rss+xml; charset=utf-8',
    },
  });
}
