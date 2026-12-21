import { ArrowUpRight } from 'lucide-react';
import type { Metadata } from 'next';
import { BannerSlot } from '@/components/common/BannerSlot';
import { getBanner } from '@/lib/api/banners';
import { apiGetPaginated } from '@/lib/api/client';
import { PublicationSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Publications',
  description: 'External articles and columns published in media outlets.',
};

export default async function PublicationsPage() {
  const [{ data: publications }, banner] = await Promise.all([
    apiGetPaginated('/publications', PublicationSchema, {
      tags: ['publications'],
      revalidate: 300,
      params: { per_page: 25 },
    }),
    getBanner('page_publications'),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      <h1 className="kmd-stagger-1 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Publications
      </h1>
      <p className="kmd-stagger-2 mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Columns, investigations, and reported features published in external media outlets.
      </p>

      {publications.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">Nothing published here yet.</p>
        </div>
      ) : (
        <div className="mt-12 space-y-3.5">
          {publications.map((pub) => (
            <article
              key={pub.slug}
              className="kmd-glass kmd-card-hover kmd-reveal group grid grid-cols-1 gap-3 rounded-xl p-5 md:grid-cols-12 md:items-center"
            >
              <div className="md:col-span-3">
                <span className="kmd-glass-pill inline-block rounded-full px-3 py-1 text-xs font-medium text-fg-secondary">
                  {pub.outlet.name}
                </span>
              </div>
              <div className="md:col-span-7">
                <h2 className="font-serif text-xl font-medium">
                  <a
                    href={pub.original_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline"
                  >
                    <span>{pub.headline}</span>
                    <ArrowUpRight
                      className="h-4 w-4 shrink-0 text-fg-muted transition-[transform,color] duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                      strokeWidth={1.6}
                      aria-hidden="true"
                    />
                  </a>
                </h2>
                {pub.description ? (
                  <p className="mt-1 text-sm text-fg-secondary">{pub.description}</p>
                ) : null}
              </div>
              <div className="text-xs tabular-nums text-fg-muted md:col-span-2 md:text-right">
                {pub.published_on}
              </div>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
