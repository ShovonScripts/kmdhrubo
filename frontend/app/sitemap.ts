import type { MetadataRoute } from 'next';
import { z } from 'zod';
import { apiGet } from '@/lib/api/client';
import { publicEnv } from '@/lib/env';

const SitemapEntrySchema = z.object({
  url: z.string(),
  last_modified: z.string().nullable().optional(),
});

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const siteUrl = publicEnv.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');

  try {
    const entries = await apiGet('/sitemap', {
      schema: z.array(SitemapEntrySchema),
      tags: ['sitemap'],
      revalidate: 3600,
    });

    return entries.map((entry) => ({
      url: entry.url,
      lastModified: entry.last_modified ? new Date(entry.last_modified) : new Date(),
    }));
  } catch {
    return [{ url: `${siteUrl}/`, lastModified: new Date() }];
  }
}
