import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { apiGet } from '@/lib/api/client';
import { PageSchema } from '@/lib/api/schemas';
import { buildMetadata } from '@/lib/seo/metadata';

const RESERVED_SLUGS = new Set([
  'home',
  'about',
  'blog',
  'talk-shows',
  'publications',
  'research',
  'photography',
  'achievements',
  'contact',
  'search',
  'api',
]);

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  if (RESERVED_SLUGS.has(slug)) {
    notFound();
  }

  const page = await apiGet(`/pages/${slug}`, {
    schema: PageSchema,
    tags: [`page:${slug}`],
    revalidate: 3600,
  });

  return buildMetadata(page.seo, page.title);
}

export default async function StaticCmsPage({ params }: Props) {
  const { slug } = await params;
  if (RESERVED_SLUGS.has(slug)) {
    notFound();
  }

  const page = await apiGet(`/pages/${slug}`, {
    schema: PageSchema,
    tags: [`page:${slug}`],
    revalidate: 3600,
  });

  return (
    <article className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <h1 className="kmd-stagger-1 font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
        {page.title}
      </h1>
      <div className="kmd-stagger-2 mt-10">
        <RichTextRenderer content={page.content} mediaMap={page.content_media} />
      </div>
    </article>
  );
}
