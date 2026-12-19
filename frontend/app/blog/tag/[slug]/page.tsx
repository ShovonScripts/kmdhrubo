import type { Metadata } from 'next';
import { z } from 'zod';
import { PostCard } from '@/components/content/PostCard';
import { apiGet, apiGetPaginated } from '@/lib/api/client';
import { PostSummarySchema } from '@/lib/api/schemas';

const TagDetailSchema = z.object({
  id: z.number(),
  name: z.string(),
  slug: z.string(),
});

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const tag = await apiGet(`/tags/${slug}`, {
    schema: TagDetailSchema,
    tags: ['posts'],
    revalidate: 3600,
  });

  return {
    title: `#${tag.name}`,
  };
}

export default async function BlogTagPage({ params }: Props) {
  const { slug } = await params;
  const [tag, { data: posts }] = await Promise.all([
    apiGet(`/tags/${slug}`, {
      schema: TagDetailSchema,
      tags: ['posts'],
      revalidate: 3600,
    }),
    apiGetPaginated('/posts', PostSummarySchema, {
      tags: ['posts', 'post-list'],
      revalidate: 300,
      params: { 'filter[tag]': slug, per_page: 12 },
    }),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Tag
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em]">
        #{tag.name}
      </h1>

      {posts.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">No articles with this tag yet.</p>
        </div>
      ) : (
        <div className="mt-12 grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3">
          {posts.map((post) => (
            <PostCard key={post.slug} post={post} />
          ))}
        </div>
      )}
    </section>
  );
}
