import type { Metadata } from 'next';
import Link from 'next/link';
import { ReadingProgress } from '@/components/article/ReadingProgress';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { PostCard } from '@/components/content/PostCard';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { JsonLd } from '@/components/seo/JsonLd';
import { apiGet } from '@/lib/api/client';
import { PostDetailSchema } from '@/lib/api/schemas';
import { publicEnv } from '@/lib/env';
import { extractToc } from '@/lib/richtext/toc';
import type { TiptapNode } from '@/lib/richtext/types';
import { buildMetadata } from '@/lib/seo/metadata';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const post = await apiGet(`/posts/${slug}`, {
    schema: PostDetailSchema,
    tags: [`post:${slug}`],
    revalidate: 3600,
  });

  return buildMetadata(post.seo, post.title);
}

export default async function BlogPostPage({ params }: Props) {
  const { slug } = await params;
  const post = await apiGet(`/posts/${slug}`, {
    schema: PostDetailSchema,
    tags: [`post:${slug}`],
    revalidate: 3600,
  });

  const siteUrl = publicEnv.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');
  const toc = post.show_toc ? extractToc(post.content as TiptapNode | null) : [];
  const primaryCategory = post.categories[0];

  const articleJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Article',
    headline: post.title,
    description: post.excerpt ?? undefined,
    datePublished: post.published_at ?? undefined,
    dateModified: post.updated_at ?? post.published_at ?? undefined,
    author: {
      '@type': 'Person',
      name: post.author?.name ?? 'KM Dhrubo',
    },
    mainEntityOfPage: `${siteUrl}/blog/${post.slug}`,
  };

  return (
    <article className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <ReadingProgress />
      <JsonLd data={articleJsonLd} />

      <header className="max-w-[68ch]">
        {primaryCategory ? (
          <Link
            href={`/blog/category/${primaryCategory.slug}`}
            className="kmd-glass-pill kmd-stagger-1 inline-block rounded-full px-3 py-1 text-[11px] font-medium uppercase tracking-[0.06em] text-fg-secondary hover:text-fg"
          >
            {primaryCategory.name}
          </Link>
        ) : null}

        <h1 className="kmd-stagger-1 mt-3 font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
          {post.title}
        </h1>

        {post.subtitle ? (
          <p className="kmd-stagger-2 mt-4 font-serif text-xl leading-[1.45] text-fg-secondary">
            {post.subtitle}
          </p>
        ) : null}

        <div className="kmd-stagger-3 mt-6 flex flex-wrap items-center gap-3 text-xs tabular-nums text-fg-muted">
          {post.author ? <span>{post.author.name}</span> : null}
          {post.published_at ? (
            <>
              <span>·</span>
              <time dateTime={post.published_at}>
                {new Date(post.published_at).toLocaleDateString('en-US', {
                  year: 'numeric',
                  month: 'long',
                  day: 'numeric',
                })}
              </time>
            </>
          ) : null}
          <span>·</span>
          <span>{post.reading_time_minutes} min read</span>
        </div>
      </header>

      {post.featured_media ? (
        <figure className="kmd-stagger-4 mt-10 max-w-[960px]">
          <div className="overflow-hidden rounded-xl border border-[var(--glass-border)] shadow-[var(--glass-shadow)]">
            <ResponsiveImage
              media={post.featured_media}
              alt={post.featured_image_alt ?? post.featured_media.alt ?? post.title}
              priority
            />
          </div>
          {post.featured_image_caption || post.featured_image_credit ? (
            <figcaption className="mt-2 text-[13px] text-fg-muted">
              {post.featured_image_caption}
              {post.featured_image_credit ? (
                <span className="ml-2 uppercase tracking-wider text-[11px]">
                  {post.featured_image_credit}
                </span>
              ) : null}
            </figcaption>
          ) : null}
        </figure>
      ) : null}

      <div className="mt-12 grid grid-cols-1 gap-12 lg:grid-cols-12">
        <div className="lg:col-span-8">
          <RichTextRenderer
            content={post.content}
            mediaMap={post.content_media}
          />
        </div>

        {toc.length > 0 ? (
          <aside className="hidden lg:col-span-4 lg:block">
            <nav aria-label="Table of contents" className="kmd-glass sticky top-24 rounded-xl p-5">
              <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
                Contents
              </p>
              <ul className="mt-3 space-y-2 text-sm text-fg-secondary">
                {toc.map((item) => (
                  <li key={item.id} style={{ paddingLeft: `${(item.level - 2) * 12}px` }}>
                    <a href={`#${item.id}`} className="transition-colors duration-150 hover:text-fg">
                      {item.text}
                    </a>
                  </li>
                ))}
              </ul>
            </nav>
          </aside>
        ) : null}
      </div>

      {post.tags.length > 0 ? (
        <div className="kmd-reveal mt-12 flex flex-wrap gap-2 border-t border-[var(--glass-border)] pt-6">
          {post.tags.map((tag) => (
            <Link
              key={tag.slug}
              href={`/blog/tag/${tag.slug}`}
              className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs text-fg-secondary hover:text-fg"
            >
              #{tag.name}
            </Link>
          ))}
        </div>
      ) : null}

      {post.related.length > 0 ? (
        <section className="kmd-reveal mt-16 border-t border-[var(--glass-border)] pt-12">
          <h2 className="font-serif text-2xl font-medium">Related Articles</h2>
          <div className="mt-8 grid grid-cols-1 gap-8 md:grid-cols-3">
            {post.related.map((rel) => (
              <PostCard key={rel.slug} post={rel} />
            ))}
          </div>
        </section>
      ) : null}
    </article>
  );
}
