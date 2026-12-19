import type { Metadata } from 'next';
import { publicEnv } from '@/lib/env';

type SeoInput = {
  title?: string | null;
  description?: string | null;
  canonical_url?: string | null;
  robots?: { index: boolean; follow: boolean };
};

export function buildMetadata(seo?: SeoInput, fallbackTitle = 'KM Dhrubo'): Metadata {
  const title = seo?.title || fallbackTitle;
  const description =
    seo?.description ||
    'Journalist, researcher, author, talk-show host and photographer.';
  const siteUrl = publicEnv.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');

  return {
    title,
    description,
    alternates: seo?.canonical_url
      ? { canonical: seo.canonical_url }
      : { canonical: siteUrl },
    robots: seo?.robots
      ? { index: seo.robots.index, follow: seo.robots.follow }
      : { index: true, follow: true },
    openGraph: {
      title,
      description,
      type: 'website',
    },
    twitter: {
      card: 'summary_large_image',
      title,
      description,
    },
  };
}
