import { ArrowLeft, ArrowRight } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { BannerSlot } from '@/components/common/BannerSlot';
import { PostCard } from '@/components/content/PostCard';
import { getBanner } from '@/lib/api/banners';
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

  const [{ data: posts, meta }, banner] = await Promise.all([
    apiGetPaginated('/posts', PostSummarySchema, {
      tags: ['posts', 'post-list'],
      revalidate: 300,
      params: { page, per_page: 12 },
    }),
    getBanner('page_blog'),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Writing
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
        Articles
      </h1>

      {posts.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">Nothing published here yet.</p>
        </div>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
          {posts.map((post) => (
            <PostCard key={post.slug} post={post} />
          ))}
        </div>
      )}

      {meta.last_page > 1 ? (
        <nav aria-label="Pagination" className="kmd-reveal mt-16 flex items-center justify-between border-t border-[var(--glass-border)] pt-6 text-sm">
          <span className="text-fg-secondary tabular-nums">
            Page {meta.current_page} of {meta.last_page}
          </span>
          <div className="flex gap-3">
            {meta.current_page > 1 ? (
              <Link
                href={`/blog?page=${meta.current_page - 1}`}
                className="kmd-btn-glass group inline-flex items-center gap-1.5 rounded-full px-5 py-2 text-xs font-medium"
              >
                <ArrowLeft className="h-3.5 w-3.5 transition-transform duration-200 group-hover:-translate-x-0.5" strokeWidth={1.6} aria-hidden="true" />
                <span>Previous</span>
              </Link>
            ) : null}
            {meta.current_page < meta.last_page ? (
              <Link
                href={`/blog?page=${meta.current_page + 1}`}
                className="kmd-btn-glass group inline-flex items-center gap-1.5 rounded-full px-5 py-2 text-xs font-medium"
              >
                <span>Next</span>
                <ArrowRight className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5" strokeWidth={1.6} aria-hidden="true" />
              </Link>
            ) : null}
          </div>
        </nav>
      ) : null}
    </section>
  );
}
