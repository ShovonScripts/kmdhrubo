import type { Metadata } from 'next';
import { z } from 'zod';
import { PostCard } from '@/components/content/PostCard';
import { apiGet, apiGetPaginated } from '@/lib/api/client';
import { PostSummarySchema } from '@/lib/api/schemas';

const CategoryDetailSchema = z.object({
  id: z.number(),
  scope: z.string(),
  name: z.string(),
  slug: z.string(),
  description: z.string().nullable().optional(),
});

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const cat = await apiGet(`/categories/post/${slug}`, {
    schema: CategoryDetailSchema,
    tags: ['posts'],
    revalidate: 3600,
  });

  return {
    title: cat.name,
    description: cat.description ?? undefined,
  };
}

export default async function BlogCategoryPage({ params }: Props) {
  const { slug } = await params;
  const [cat, { data: posts }] = await Promise.all([
    apiGet(`/categories/post/${slug}`, {
      schema: CategoryDetailSchema,
      tags: ['posts'],
      revalidate: 3600,
    }),
    apiGetPaginated('/posts', PostSummarySchema, {
      tags: ['posts', 'post-list'],
      revalidate: 300,
      params: { 'filter[category]': slug, per_page: 12 },
    }),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Category
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em]">
        {cat.name}
      </h1>
      {cat.description ? (
        <p className="kmd-stagger-3 mt-4 max-w-[60ch] text-fg-secondary">{cat.description}</p>
      ) : null}

      {posts.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">No articles in this category yet.</p>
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
