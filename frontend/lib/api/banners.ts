import { apiGet } from '@/lib/api/client';
import { SiteSchema, type BannerSlotDto } from '@/lib/api/schemas';

export type BannerSlotKey =
  | 'top_bar'
  | 'home_mid'
  | 'home_bottom'
  | 'page_blog'
  | 'page_research'
  | 'page_talk_shows'
  | 'page_publications'
  | 'page_photography'
  | 'page_achievements'
  | 'page_about'
  | 'page_contact'
  | 'page_live_events';

export async function getSiteBanners(): Promise<Record<string, BannerSlotDto>> {
  try {
    const site = await apiGet('/site', {
      schema: SiteSchema,
      tags: ['settings', 'menus'],
      revalidate: 3600,
    });
    return site.banners ?? {};
  } catch {
    return {};
  }
}

export async function getBanner(key: BannerSlotKey): Promise<BannerSlotDto | null> {
  const banners = await getSiteBanners();
  const slot = banners[key];
  if (!slot || !slot.enabled) {
    return null;
  }
  return slot;
}
