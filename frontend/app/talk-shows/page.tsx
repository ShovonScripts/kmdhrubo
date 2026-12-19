import type { Metadata } from 'next';
import Link from 'next/link';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { apiGetPaginated } from '@/lib/api/client';
import { TalkShowSummarySchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Talk Shows',
  description: 'Broadcast appearances, interviews, and talk shows.',
};

export default async function TalkShowsPage() {
  const { data: shows } = await apiGetPaginated('/talk-shows', TalkShowSummarySchema, {
    tags: ['talk-shows'],
    revalidate: 300,
    params: { per_page: 12 },
  });

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <h1 className="font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Talk Shows
      </h1>
      <p className="mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Broadcast appearances, hosted discussions, and interviews.
      </p>

      {shows.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
          {shows.map((show) => (
            <article
              key={show.slug}
              className="kmd-card-hover group flex flex-col justify-between rounded-[4px] border border-border bg-bg p-5 hover:border-border-strong hover:bg-surface"
            >
              <div>
                {show.thumbnail ? (
                  <div className="mb-4 overflow-hidden border border-border">
                    <ResponsiveImage
                      media={show.thumbnail}
                      alt={show.headline}
                      className="aspect-video w-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.015]"
                    />
                  </div>
                ) : null}
                <p className="text-xs font-medium text-accent">
                  {show.program_name ?? show.external_source_name ?? 'Appearance'}
                </p>
                <h2 className="mt-2 font-serif text-xl font-medium leading-snug">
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
              <p className="mt-4 border-t border-border pt-3 text-xs tabular-nums text-fg-muted">
                {show.show_date}
              </p>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
