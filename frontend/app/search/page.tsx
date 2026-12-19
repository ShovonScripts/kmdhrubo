import type { Metadata } from 'next';
import Link from 'next/link';
import { z } from 'zod';
import { getServerEnv } from '@/lib/env';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Search',
  robots: { index: false, follow: false },
};

const SearchItemSchema = z.object({
  content_type: z.string(),
  title: z.string(),
  snippet: z.string(),
  url_path: z.string().nullable().optional(),
  external_url: z.string().nullable().optional(),
  published_at: z.string().nullable().optional(),
});

type Props = {
  searchParams: Promise<{ q?: string; type?: string }>;
};

export default async function SearchPage({ searchParams }: Props) {
  const { q = '', type = '' } = await searchParams;
  const query = q.trim();
  let results: z.infer<typeof SearchItemSchema>[] = [];

  if (query.length >= 2) {
    try {
      const { API_BASE_URL } = getServerEnv();
      const base = API_BASE_URL.replace(/\/$/, '');
      const url = new URL(`${base}/search`);
      url.searchParams.set('q', query);
      if (type) url.searchParams.set('type', type);

      const res = await fetch(url.toString(), {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
      });
      if (res.ok) {
        const json = (await res.json()) as { data?: unknown };
        results = z.array(SearchItemSchema).parse(json.data ?? []);
      }
    } catch {
      results = [];
    }
  }

  return (
    <section className="mx-auto max-w-[900px] px-5 py-16 md:px-8 md:py-24">
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Archive Search
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em]">
        Search
      </h1>

      <form method="GET" action="/search" className="mt-8 flex gap-3">
        <label htmlFor="search-q" className="sr-only">
          Search query
        </label>
        <input
          id="search-q"
          name="q"
          type="search"
          defaultValue={query}
          placeholder="Search articles, research, talk shows…"
          className="h-12 flex-1 border border-border-strong bg-bg px-4 text-sm text-fg"
        />
        <button
          type="submit"
          className="h-12 border border-inverse-bg bg-inverse-bg px-6 text-sm font-medium text-inverse-fg hover:bg-transparent hover:text-fg"
        >
          Search
        </button>
      </form>

      {query.length >= 2 ? (
        <div className="mt-10 divide-y divide-border border-t border-b border-border">
          {results.length === 0 ? (
            <p className="py-8 text-sm text-fg-muted">No results found for “{query}”.</p>
          ) : (
            results.map((item, idx) => {
              const href = item.url_path ?? item.external_url ?? '/';
              const cleanTitle = item.title.replace(/<\/?mark>/g, '');
              const cleanSnippet = item.snippet.replace(/<\/?mark>/g, '');
              return (
                <article key={`${href}-${idx}`} className="py-5">
                  <p className="text-xs uppercase tracking-wider text-fg-muted">
                    {item.content_type.replace('_', ' ')}
                  </p>
                  <h2 className="mt-1 font-serif text-xl font-medium">
                    {item.external_url ? (
                      <a href={href} target="_blank" rel="noopener noreferrer" className="hover:underline">
                        {cleanTitle} ↗
                      </a>
                    ) : (
                      <Link href={href} className="hover:underline">
                        {cleanTitle}
                      </Link>
                    )}
                  </h2>
                  {cleanSnippet ? (
                    <p className="mt-1 text-sm text-fg-secondary">{cleanSnippet}</p>
                  ) : null}
                </article>
              );
            })
          )}
        </div>
      ) : null}
    </section>
  );
}
