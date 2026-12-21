import { ArrowUpRight } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { BannerSlot } from '@/components/common/BannerSlot';
import { getBanner } from '@/lib/api/banners';
import { apiGetPaginated } from '@/lib/api/client';
import { ResearchSummarySchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Research',
  description: 'Academic papers, working papers, and research projects.',
};

export default async function ResearchPage() {
  const [{ data: items }, banner] = await Promise.all([
    apiGetPaginated('/research', ResearchSummarySchema, {
      tags: ['research'],
      revalidate: 300,
      params: { per_page: 20 },
    }),
    getBanner('page_research'),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      <h1 className="kmd-stagger-1 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Research
      </h1>
      <p className="kmd-stagger-2 mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Peer-reviewed papers, working papers, and academic research projects.
      </p>

      {items.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">Nothing published here yet.</p>
        </div>
      ) : (
        <div className="mt-12 space-y-4">
          {items.map((item) => (
            <article
              key={item.slug}
              className="kmd-glass kmd-card-hover kmd-reveal group rounded-xl p-6"
            >
              <div className="flex flex-wrap items-center gap-2 text-xs text-fg-muted">
                <span className="kmd-glass-pill rounded-full px-2.5 py-0.5 text-[11px] font-medium capitalize text-fg-secondary">
                  {item.type.replace('_', ' ')}
                </span>
                <span className="kmd-glass-pill rounded-full px-2.5 py-0.5 text-[11px] capitalize text-fg-muted">
                  {item.research_status.replace('_', ' ')}
                </span>
                {item.publication_date ? (
                  <>
                    <span aria-hidden="true">·</span>
                    <span className="tabular-nums">{item.publication_date}</span>
                  </>
                ) : null}
              </div>
              <h2 className="mt-3 font-serif text-2xl font-medium">
                <Link
                  href={`/research/${item.slug}`}
                  className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline"
                >
                  <span>{item.title}</span>
                  <ArrowUpRight
                    className="h-4 w-4 shrink-0 text-fg-muted transition-[transform,color] duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                    strokeWidth={1.6}
                    aria-hidden="true"
                  />
                </Link>
              </h2>
              {item.venue ? (
                <p className="mt-1.5 text-sm text-fg-secondary">{item.venue}</p>
              ) : null}
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
