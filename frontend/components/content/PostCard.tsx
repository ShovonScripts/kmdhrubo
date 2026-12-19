import Link from 'next/link';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { PostSummaryDto } from '@/lib/api/schemas';

type Props = {
  post: PostSummaryDto;
};

export function PostCard({ post }: Props) {
  const primaryCategory = post.categories[0];
  const dateLabel = post.published_at
    ? new Date(post.published_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
      })
    : null;

  return (
    <article className="group flex flex-col">
      {post.featured_media ? (
        <Link href={`/blog/${post.slug}`} className="mb-4 block overflow-hidden border border-border">
          <ResponsiveImage
            media={post.featured_media}
            alt={post.featured_media.alt ?? post.title}
            sizes="(max-width: 768px) 100vw, 380px"
            className="aspect-3/2 w-full object-cover transition-transform duration-300 group-hover:scale-[1.01]"
          />
        </Link>
      ) : null}

      {primaryCategory ? (
        <Link
          href={`/blog/category/${primaryCategory.slug}`}
          className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted hover:text-fg"
        >
          {primaryCategory.name}
        </Link>
      ) : null}

      <h3 className="mt-2 font-serif text-[22px] font-medium leading-tight tracking-[-0.01em] text-fg">
        <Link
          href={`/blog/${post.slug}`}
          className="group-hover:underline group-hover:decoration-1 group-hover:underline-offset-4"
        >
          {post.title}
        </Link>
      </h3>

      {post.excerpt ? (
        <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-fg-secondary">
          {post.excerpt}
        </p>
      ) : null}

      <div className="mt-3 flex items-center gap-3 text-xs tabular-nums text-fg-muted">
        {dateLabel ? <time dateTime={post.published_at ?? undefined}>{dateLabel}</time> : null}
        <span>·</span>
        <span>{post.reading_time_minutes} min read</span>
      </div>
    </article>
  );
}
