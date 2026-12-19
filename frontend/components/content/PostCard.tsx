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
      className={`group flex flex-col justify-between rounded-[4px] border border-border bg-bg p-6 transition-[background-color,border-color] duration-200 ease-out hover:border-border-strong hover:bg-surface ${
        isLead ? 'md:p-8' : ''
      }`}
    >
      <div>
        {post.featured_media ? (
          <Link
            href={`/blog/${post.slug}`}
            className="mb-5 block overflow-hidden border border-border"
          >
            <ResponsiveImage
              media={post.featured_media}
              alt={post.featured_media.alt ?? post.title}
              sizes={isLead ? '(max-width: 768px) 100vw, 680px' : '(max-width: 768px) 100vw, 380px'}
              className="aspect-3/2 w-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.015]"
            />
          </Link>
        ) : null}

        {primaryCategory ? (
          <Link
            href={`/blog/category/${primaryCategory.slug}`}
            className="inline-block text-xs font-medium text-fg-muted transition-colors hover:text-fg"
          >
            {primaryCategory.name}
          </Link>
        ) : null}

        <h3
          className={`mt-2.5 font-serif font-medium leading-[1.2] tracking-[-0.015em] text-fg ${
            isLead ? 'text-2xl md:text-3xl' : 'text-[21px]'
          }`}
        >
          <Link
            href={`/blog/${post.slug}`}
            className="underline-offset-4 group-hover:underline group-hover:decoration-1"
          >
            {post.title}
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

      <div className="mt-6 flex items-center gap-2.5 border-t border-border pt-4 text-xs tabular-nums text-fg-muted">
        {dateLabel ? <time dateTime={post.published_at ?? undefined}>{dateLabel}</time> : null}
        <span aria-hidden="true">·</span>
        <span>{post.reading_time_minutes} min read</span>
      </div>
    </article>
  );
}
