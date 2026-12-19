import { ArrowUpRight } from 'lucide-react';
import Link from 'next/link';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { PostSummaryDto } from '@/lib/api/schemas';

type Props = {
  post: PostSummaryDto;
  variant?: 'default' | 'lead';
};

export function PostCard({ post, variant = 'default' }: Props) {
  const primaryCategory = post.categories[0];
  const dateLabel = post.published_at
    ? new Date(post.published_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
      })
    : null;

  const isLead = variant === 'lead';

  return (
    <article
      className={`kmd-glass kmd-card-hover kmd-reveal group flex flex-col justify-between rounded-xl p-6 ${
        isLead ? 'md:p-8' : ''
      }`}
    >
      <div>
        {post.featured_media ? (
          <Link
            href={`/blog/${post.slug}`}
            className="mb-5 block overflow-hidden rounded-lg border border-[var(--glass-border)]"
          >
            <ResponsiveImage
              media={post.featured_media}
              alt={post.featured_media.alt ?? post.title}
              sizes={isLead ? '(max-width: 768px) 100vw, 680px' : '(max-width: 768px) 100vw, 380px'}
              className="aspect-3/2 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
            />
          </Link>
        ) : null}

        {primaryCategory ? (
          <Link
            href={`/blog/category/${primaryCategory.slug}`}
            className="kmd-glass-pill inline-block rounded-full px-2.5 py-0.5 text-[11px] font-medium tracking-wide text-fg-secondary hover:text-fg"
          >
            {primaryCategory.name}
          </Link>
        ) : null}

        <h3
          className={`mt-3 font-serif font-medium leading-[1.2] tracking-[-0.015em] text-fg ${
            isLead ? 'text-2xl md:text-3xl' : 'text-[21px]'
          }`}
        >
          <Link
            href={`/blog/${post.slug}`}
            className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline group-hover:decoration-1"
          >
            <span>{post.title}</span>
          </Link>
        </h3>

        {post.excerpt ? (
          <p
            className={`mt-3 leading-relaxed text-fg-secondary ${
              isLead ? 'line-clamp-3 text-base' : 'line-clamp-2 text-sm'
            }`}
          >
            {post.excerpt}
          </p>
        ) : null}
      </div>

      <div className="mt-6 flex items-center justify-between gap-2.5 border-t border-[var(--glass-border)] pt-4 text-xs tabular-nums text-fg-muted">
        <div className="flex items-center gap-2.5">
          {dateLabel ? <time dateTime={post.published_at ?? undefined}>{dateLabel}</time> : null}
          <span aria-hidden="true">·</span>
          <span>{post.reading_time_minutes} min read</span>
        </div>

        <Link
          href={`/blog/${post.slug}`}
          aria-label={`Read ${post.title}`}
          className="inline-flex items-center text-fg-muted transition-[transform,color] duration-200 ease-[var(--ease-out)] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
        >
          <ArrowUpRight className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
        </Link>
      </div>
    </article>
  );
}
