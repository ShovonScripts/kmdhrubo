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
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Academic Output
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Research
      </h1>

      {items.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 divide-y divide-border border-t border-b border-border">
          {items.map((item) => (
            <article key={item.slug} className="py-6">
              <div className="flex flex-wrap items-center gap-3 text-xs uppercase tracking-wider text-fg-muted">
                <span>{item.type.replace('_', ' ')}</span>
                <span>·</span>
                <span>{item.research_status.replace('_', ' ')}</span>
                {item.publication_date ? (
                  <>
                    <span>·</span>
                    <span className="tabular-nums">{item.publication_date}</span>
                  </>
                ) : null}
              </div>
              <h2 className="mt-2 font-serif text-2xl font-medium">
                <Link href={`/research/${item.slug}`} className="hover:underline">
                  {item.title}
                </Link>
              </h2>
              {item.venue ? (
                <p className="mt-1 text-sm text-fg-secondary">{item.venue}</p>
              ) : null}
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
