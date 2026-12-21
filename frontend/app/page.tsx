import { ArrowRight } from 'lucide-react';
import Link from 'next/link';
import { BannerSlot } from '@/components/common/BannerSlot';
import { PostCard } from '@/components/content/PostCard';
import { HeroSection } from '@/components/home/HeroSection';
import { LiveEventsStrip } from '@/components/home/LiveEventsStrip';
import { getSiteBanners } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';
import { HomeSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

async function getHomeData() {
  try {
    return await apiGet('/home', {
      schema: HomeSchema,
      tags: ['home'],
      revalidate: 3600,
    });
  } catch {
    return { sections: [] };
  }
}

function readCta(raw: unknown, fallback: { label: string; url: string }) {
  if (raw && typeof raw === 'object') {
    const obj = raw as { label?: unknown; url?: unknown };
    if (typeof obj.label === 'string' && typeof obj.url === 'string') {
      return { label: obj.label, url: obj.url };
    }
  }
  return fallback;
}

export default async function Home() {
  const [{ sections }, banners] = await Promise.all([getHomeData(), getSiteBanners()]);

  if (sections.length === 0) {
    return (
      <>
        <HeroSection
          headline="KM Dhrubo"
          intro="Journalist, researcher, author, talk-show host and photographer."
          designations={['Journalist', 'Researcher', 'Author', 'Talk Show Host', 'Photographer']}
        />
        <BannerSlot banner={banners.home_mid} variant="section" />
        <BannerSlot banner={banners.home_bottom} variant="section" />
      </>
    );
  }

  const midBannerIndex = sections.findIndex((s) => s.type === 'featured_posts');

  return (
    <div>
      {sections.map((section, index) => {
        if (section.type === 'hero') {
          const headline = String(section.config?.headline ?? section.title ?? 'KM Dhrubo');
          const intro = String(section.config?.intro ?? section.description ?? '');
          const defaultPreset =
            typeof section.config?.preset === 'string'
              ? section.config.preset
              : 'editorial-glass';
          const rawMode = section.config?.hero_image_mode;
          const heroImageMode =
            rawMode === 'frame' || rawMode === 'background' || rawMode === 'hidden' || rawMode === 'auto'
              ? rawMode
              : 'auto';
          const rawOverlay = section.config?.hero_image_overlay;
          const heroImageOverlay =
            rawOverlay === 'light' || rawOverlay === 'balanced' || rawOverlay === 'strong'
              ? rawOverlay
              : 'balanced';
          const heroImageAlt =
            typeof section.config?.hero_image_alt === 'string'
              ? section.config.hero_image_alt
              : null;
          const heroImageCaption =
            typeof section.config?.hero_image_caption === 'string'
              ? section.config.hero_image_caption
              : null;
          const rawSlider =
            section.config?.slider && typeof section.config.slider === 'object'
              ? (section.config.slider as Record<string, unknown>)
              : {};
          const rawAspect = rawSlider.aspect;
          const sliderAspect: 'cinema' | 'wide' | 'tall' =
            rawAspect === 'cinema' || rawAspect === 'wide' || rawAspect === 'tall'
              ? rawAspect
              : 'wide';
          const rawTransition = rawSlider.transition;
          const sliderTransition: 'fade' | 'slide' | 'zoom' =
            rawTransition === 'fade' || rawTransition === 'slide' || rawTransition === 'zoom'
              ? rawTransition
              : 'fade';
          const sliderSettings = {
            autoplay: typeof rawSlider.autoplay === 'boolean' ? rawSlider.autoplay : true,
            interval: typeof rawSlider.interval === 'number' ? rawSlider.interval : 6000,
            aspect: sliderAspect,
            transition: sliderTransition,
          };

          const primaryCta = readCta(section.config?.cta_primary, {
            label: 'Read articles',
            url: '/blog',
          });
          const secondaryCta = readCta(section.config?.cta_secondary, {
            label: 'Get in touch',
            url: '/contact',
          });

          return (
            <div key={section.id}>
              <HeroSection
                headline={headline}
                intro={intro}
                designations={section.designations}
                defaultPreset={defaultPreset}
                portrait={section.hero_image ?? section.portrait}
                heroImageMode={heroImageMode}
                heroImageOverlay={heroImageOverlay}
                heroImageAlt={heroImageAlt}
                heroImageCaption={heroImageCaption}
                slides={section.hero_slides}
                sliderSettings={sliderSettings}
                location={section.location}
                latestPost={section.latest_post}
                stats={section.stats}
                primaryCta={primaryCta}
                secondaryCta={secondaryCta}
              />
              <LiveEventsStrip />
            </div>
          );
        }

        if (section.type === 'featured_posts' || section.type === 'latest_posts') {
          const [lead, ...rest] = section.items;
          const showMidAfter = index === midBannerIndex;

          return (
            <div key={section.id}>
              <section
                className="mx-auto max-w-[1200px] border-b border-border/70 px-5 py-16 md:px-8 md:py-20 xl:px-12"
              >
                <div className="flex items-baseline justify-between gap-4">
                  {section.title ? (
                    <h2 className="font-serif text-2xl font-medium tracking-[-0.015em] text-fg md:text-3xl">
                      {section.title}
                    </h2>
                  ) : null}
                  <Link
                    href="/blog"
                    className="kmd-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                  >
                    <span>View all</span>
                    <ArrowRight className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
                  </Link>
                </div>

                {section.items.length === 0 ? (
                  <p className="mt-6 text-sm text-fg-muted">Nothing published here yet.</p>
                ) : section.type === 'featured_posts' && lead && rest.length > 0 ? (
                  <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="lg:col-span-7">
                      <PostCard post={lead} variant="lead" />
                    </div>
                    <div className="grid grid-cols-1 gap-6 lg:col-span-5">
                      {rest.map((post) => (
                        <PostCard key={post.slug} post={post} />
                      ))}
                    </div>
                  </div>
                ) : (
                  <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {section.items.map((post) => (
                      <PostCard key={post.slug} post={post} />
                    ))}
                  </div>
                )}
              </section>
              {showMidAfter ? <BannerSlot banner={banners.home_mid} variant="section" /> : null}
            </div>
          );
        }

        return null;
      })}

      {midBannerIndex === -1 ? <BannerSlot banner={banners.home_mid} variant="section" /> : null}
      <BannerSlot banner={banners.home_bottom} variant="section" />
    </div>
  );
}
