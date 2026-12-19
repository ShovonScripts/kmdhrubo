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
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Broadcast & Media
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Talk Shows
      </h1>

      {shows.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-3">
          {shows.map((show) => (
            <article key={show.slug} className="group flex flex-col border border-border p-4">
              {show.thumbnail ? (
                <div className="mb-4 overflow-hidden border border-border">
                  <ResponsiveImage
                    media={show.thumbnail}
                    alt={show.headline}
                    className="aspect-video w-full object-cover"
                  />
                </div>
              ) : null}
              <p className="text-xs uppercase tracking-[0.06em] text-fg-muted">
                {show.program_name ?? show.external_source_name ?? 'Appearance'}
              </p>
              <h2 className="mt-2 font-serif text-xl font-medium">
                {show.mode === 'external' && show.external_url ? (
                  <a
                    href={show.external_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="hover:underline"
                  >
                    {show.headline} ↗
                  </a>
                ) : (
                  <Link href={`/talk-shows/${show.slug}`} className="hover:underline">
                    {show.headline}
                  </Link>
                )}
              </h2>
              <p className="mt-2 text-xs tabular-nums text-fg-muted">{show.show_date}</p>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
