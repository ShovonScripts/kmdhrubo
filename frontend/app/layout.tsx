import type { Metadata, Viewport } from 'next';
import { Inter, JetBrains_Mono, Newsreader } from 'next/font/google';
import { Tracker } from '@/components/analytics/Tracker';
import { SoundProvider } from '@/components/audio/SoundProvider';
import { AnnouncementPopup } from '@/components/common/AnnouncementPopup';
import { TopAnnouncementBar } from '@/components/common/TopAnnouncementBar';
import { SiteFooter } from '@/components/layout/SiteFooter';
import { SiteHeader } from '@/components/layout/SiteHeader';
import { ScrollEffects } from '@/components/layout/ScrollEffects';
import { ThemeProvider } from '@/components/theme/ThemeProvider';
import { apiGet } from '@/lib/api/client';
import { SiteSchema, type SiteDto } from '@/lib/api/schemas';
import './globals.css';

const newsreader = Newsreader({
  variable: '--font-newsreader',
  subsets: ['latin'],
  display: 'swap',
});

const inter = Inter({
  variable: '--font-inter',
  subsets: ['latin'],
  display: 'swap',
});

const jetbrainsMono = JetBrains_Mono({
  variable: '--font-jetbrains-mono',
  subsets: ['latin'],
  display: 'swap',
});

export async function generateMetadata(): Promise<Metadata> {
  const site = await getSiteData();
  const siteName = site?.name || 'KM Dhrubo';
  const rawTemplate = site?.defaults.seo.title_template?.trim() || `%s — ${siteName}`;
  const template = rawTemplate.includes('%s') ? rawTemplate : `%s — ${siteName}`;
  const description =
    site?.description?.trim() ||
    site?.tagline?.trim() ||
    'Journalist, researcher, writer, talk-show host and photographer.';
  const robotsIndex = site?.defaults.seo.robots_index ?? true;
  const ogImageUrl = site?.default_og_image?.url;
  const twitterHandle = site?.defaults.seo.twitter_handle?.trim();

  return {
    title: {
      default: siteName,
      template,
    },
    description,
    robots: robotsIndex ? { index: true, follow: true } : { index: false, follow: false },
    icons: site?.favicon?.url ? { icon: site.favicon.url } : undefined,
    openGraph: {
      siteName,
      title: siteName,
      description,
      images: ogImageUrl ? [{ url: ogImageUrl }] : undefined,
    },
    twitter: {
      card: ogImageUrl ? 'summary_large_image' : 'summary',
      title: siteName,
      description,
      creator: twitterHandle || undefined,
      images: ogImageUrl ? [ogImageUrl] : undefined,
    },
  };
}

export const viewport: Viewport = {
  themeColor: [
    { media: '(prefers-color-scheme: light)', color: '#ffffff' },
    { media: '(prefers-color-scheme: dark)', color: '#0a0a0a' },
  ],
};

async function getSiteData(): Promise<SiteDto | null> {
  try {
    return await apiGet('/site', {
      schema: SiteSchema,
      tags: ['settings', 'menus'],
      revalidate: 3600,
    });
  } catch {
    return null;
  }
}

export default async function RootLayout({ children }: LayoutProps<'/'>) {
  const site = await getSiteData();
  const siteName = site?.name ?? 'KM Dhrubo';

  return (
    <html
      lang={site?.locale || 'en'}
      suppressHydrationWarning
      className={`${newsreader.variable} ${inter.variable} ${jetbrainsMono.variable} h-full antialiased`}
    >
      <head>
        <script
          dangerouslySetInnerHTML={{
            __html: `(function(){try{var t=localStorage.getItem('theme');var d=t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme:dark)').matches);var r=document.documentElement;r.classList.toggle('dark',d);r.style.colorScheme=d?'dark':'light';}catch(e){}})();`,
          }}
        />
      </head>
      <body className="min-h-full flex flex-col text-fg" suppressHydrationWarning>
        <ThemeProvider>
          <SoundProvider>
            <div className="kmd-ambient-bg" aria-hidden="true" />
            <ScrollEffects />
            <a
              href="#main-content"
              className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-inverse-bg focus:px-4 focus:py-2 focus:text-sm focus:text-inverse-fg"
            >
              Skip to content
            </a>
            <TopAnnouncementBar banner={site?.banners?.top_bar} />
            <SiteHeader
              siteName={siteName}
              items={site?.menus.header ?? []}
            />
            <main id="main-content" className="kmd-enter flex-1">
              {children}
            </main>
            <SiteFooter
              siteName={siteName}
              tagline={site?.tagline}
              footerNote={site?.footer_note}
              footerItems={site?.menus.footer ?? []}
              legalItems={site?.menus.footer_legal ?? []}
              newsletterEnabled={site?.features.newsletter ?? true}
            />
            <Tracker
              enabled={site?.features.analytics ?? true}
              respectDnt={site?.analytics?.respect_dnt ?? true}
            />
            <AnnouncementPopup announcement={site?.announcement} />
          </SoundProvider>
        </ThemeProvider>
      </body>
    </html>
  );
}
