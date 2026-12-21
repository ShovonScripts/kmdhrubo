import type { Metadata } from 'next';
import Link from 'next/link';
import { BannerSlot } from '@/components/common/BannerSlot';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { getBanner } from '@/lib/api/banners';
import { apiGetPaginated } from '@/lib/api/client';
import { TalkShowSummarySchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Talk Shows',
  description: 'Broadcast appearances, interviews, and talk shows.',
};

export default async function TalkShowsPage() {
  const [{ data: shows }, banner] = await Promise.all([
    apiGetPaginated('/talk-shows', TalkShowSummarySchema, {
      tags: ['talk-shows'],
      revalidate: 300,
      params: { per_page: 12 },
    }),
    getBanner('page_talk_shows'),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      <h1 className="kmd-stagger-1 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Talk Shows
      </h1>
      <p className="kmd-stagger-2 mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Broadcast appearances, hosted discussions, and interviews.
      </p>

      {shows.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">Nothing published here yet.</p>
        </div>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
          {shows.map((show) => (
            <article
              key={show.slug}
              className="kmd-glass kmd-card-hover kmd-reveal group flex flex-col justify-between rounded-xl p-5"
            >
              <div>
                {show.thumbnail ? (
                  <div className="mb-4 overflow-hidden rounded-lg border border-[var(--glass-border)]">
                    <ResponsiveImage
                      media={show.thumbnail}
                      alt={show.headline}
                      className="aspect-video w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
                    />
                  </div>
                ) : null}
                <span className="kmd-glass-pill inline-block rounded-full px-2.5 py-0.5 text-[11px] font-medium text-fg-secondary">
                  {show.program_name ?? show.external_source_name ?? 'Appearance'}
                </span>
                <h2 className="mt-2.5 font-serif text-xl font-medium leading-snug">
                  {show.mode === 'external' && show.external_url ? (
                    <a
                      href={show.external_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="underline-offset-4 group-hover:underline"
                    >
                      {show.headline} ↗
                    </a>
                  ) : (
                    <Link
                      href={`/talk-shows/${show.slug}`}
                      className="underline-offset-4 group-hover:underline"
                    >
                      {show.headline}
                    </Link>
                  )}
                </h2>
              </div>
              <p className="mt-4 border-t border-[var(--glass-border)] pt-3 text-xs tabular-nums text-fg-muted">
                {show.show_date}
              </p>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
