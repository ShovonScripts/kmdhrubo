import { ArrowUpRight, Search } from 'lucide-react';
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
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Archive Search
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em]">
        Search
      </h1>

      <form method="GET" action="/search" className="kmd-stagger-3 mt-8 flex flex-col gap-3 sm:flex-row">
        <label htmlFor="search-q" className="sr-only">
          Search query
        </label>
        <input
          id="search-q"
          name="q"
          type="search"
          defaultValue={query}
          placeholder="Search articles, research, talk shows…"
          className="h-12 flex-1 rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg)] px-5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        />
        <button
          type="submit"
          className="kmd-btn-gradient inline-flex h-12 items-center justify-center gap-2 rounded-full border px-6 text-sm font-medium"
        >
          <Search className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
          <span>Search</span>
        </button>
      </form>

      {query.length >= 2 ? (
        <div className="mt-10 space-y-3.5">
          {results.length === 0 ? (
            <div className="kmd-glass kmd-enter rounded-xl p-8">
              <p className="text-sm text-fg-muted">No results found for “{query}”.</p>
            </div>
          ) : (
            results.map((item, idx) => {
              const href = item.url_path ?? item.external_url ?? '/';
              const cleanTitle = item.title.replace(/<\/?mark>/g, '');
              const cleanSnippet = item.snippet.replace(/<\/?mark>/g, '');
              return (
                <article
                  key={`${href}-${idx}`}
                  className="kmd-glass kmd-card-hover kmd-reveal group rounded-xl p-5"
                >
                  <span className="kmd-glass-pill inline-block rounded-full px-2.5 py-0.5 text-[11px] font-medium uppercase tracking-wider text-fg-secondary">
                    {item.content_type.replace('_', ' ')}
                  </span>
                  <h2 className="mt-2 font-serif text-xl font-medium">
                    {item.external_url ? (
                      <a
                        href={href}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline"
                      >
                        <span>{cleanTitle}</span>
                        <ArrowUpRight className="h-4 w-4 shrink-0 text-fg-muted transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg" strokeWidth={1.6} aria-hidden="true" />
                      </a>
                    ) : (
                      <Link
                        href={href}
                        className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline"
                      >
                        <span>{cleanTitle}</span>
                        <ArrowUpRight className="h-4 w-4 shrink-0 text-fg-muted transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg" strokeWidth={1.6} aria-hidden="true" />
                      </Link>
                    )}
                  </h2>
                  {cleanSnippet ? (
                    <p className="mt-1.5 text-sm text-fg-secondary">{cleanSnippet}</p>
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
