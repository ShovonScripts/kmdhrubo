import type { Metadata } from 'next';
import Link from 'next/link';
import { apiGetPaginated } from '@/lib/api/client';
import { ResearchSummarySchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Research',
  description: 'Academic papers, working papers, and research projects.',
};

export default async function ResearchPage() {
  const { data: items } = await apiGetPaginated('/research', ResearchSummarySchema, {
    tags: ['research'],
    revalidate: 300,
    params: { per_page: 20 },
  });

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <h1 className="font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Research
      </h1>
      <p className="mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Peer-reviewed papers, working papers, and academic research projects.
      </p>

      {items.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 space-y-4">
          {items.map((item) => (
            <article
              key={item.slug}
              className="kmd-card-hover rounded-[4px] border border-border bg-bg p-6 hover:border-border-strong hover:bg-surface"
            >
              <div className="flex flex-wrap items-center gap-2.5 text-xs text-fg-muted">
                <span className="font-medium text-accent capitalize">
                  {item.type.replace('_', ' ')}
                </span>
                <span aria-hidden="true">·</span>
                <span className="capitalize">{item.research_status.replace('_', ' ')}</span>
                {item.publication_date ? (
                  <>
                    <span aria-hidden="true">·</span>
                    <span className="tabular-nums">{item.publication_date}</span>
                  </>
                ) : null}
              </div>
              <h2 className="mt-2 font-serif text-2xl font-medium">
                <Link href={`/research/${item.slug}`} className="underline-offset-4 hover:underline">
                  {item.title}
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
