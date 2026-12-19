import type { Metadata } from 'next';
import { apiGetPaginated } from '@/lib/api/client';
import { PublicationSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Publications',
  description: 'External articles and columns published in media outlets.',
};

export default async function PublicationsPage() {
  const { data: publications } = await apiGetPaginated('/publications', PublicationSchema, {
    tags: ['publications'],
    revalidate: 300,
    params: { per_page: 25 },
  });

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        External Press
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Publications
      </h1>

      {publications.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 divide-y divide-border border-t border-b border-border">
          {publications.map((pub) => (
            <article key={pub.slug} className="grid grid-cols-1 gap-3 py-6 md:grid-cols-12 md:items-center">
              <div className="text-xs font-medium uppercase tracking-wider text-fg-muted md:col-span-3">
                {pub.outlet.name}
              </div>
              <div className="md:col-span-7">
                <h2 className="font-serif text-xl font-medium">
                  <a
                    href={pub.original_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="hover:underline"
                  >
                    {pub.headline} ↗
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
