import type { Metadata } from 'next';
import Link from 'next/link';
import { PostCard } from '@/components/content/PostCard';
import { apiGetPaginated } from '@/lib/api/client';
import { PostSummarySchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Blog',
  description: 'Articles, essays, and reporting by KM Dhrubo.',
};

type Props = {
  searchParams: Promise<{ page?: string }>;
};

export default async function BlogPage({ searchParams }: Props) {
  const { page: pageParam } = await searchParams;
  const page = Math.max(1, Number(pageParam ?? '1') || 1);

  const { data: posts, meta } = await apiGetPaginated('/posts', PostSummarySchema, {
    tags: ['posts', 'post-list'],
    revalidate: 300,
    params: { page, per_page: 12 },
  });

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Writing
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
        Articles
      </h1>

      {posts.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-3">
          {posts.map((post) => (
            <PostCard key={post.slug} post={post} />
          ))}
        </div>
      )}

      {meta.last_page > 1 ? (
        <nav aria-label="Pagination" className="mt-16 flex items-center justify-between border-t border-border pt-6 text-sm">
          <span>
            Page {meta.current_page} of {meta.last_page}
          </span>
          <div className="flex gap-3">
            {meta.current_page > 1 ? (
              <Link
                href={`/blog?page=${meta.current_page - 1}`}
                className="border border-border-strong px-4 py-2 hover:bg-surface-2"
              >
                Previous
              </Link>
            ) : null}
            {meta.current_page < meta.last_page ? (
              <Link
                href={`/blog?page=${meta.current_page + 1}`}
                className="border border-border-strong px-4 py-2 hover:bg-surface-2"
              >
                Next
              </Link>
            ) : null}
          </div>
        </nav>
      ) : null}
    </section>
  );
}
