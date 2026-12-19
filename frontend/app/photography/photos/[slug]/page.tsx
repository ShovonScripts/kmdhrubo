import type { Metadata } from 'next';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { apiGet } from '@/lib/api/client';
import { PhotoSchema } from '@/lib/api/schemas';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const photo = await apiGet(`/photography/photos/${slug}`, {
    schema: PhotoSchema,
    tags: [`photo:${slug}`],
    revalidate: 3600,
  });

  return {
    title: photo.title,
    description: photo.caption ?? undefined,
  };
}

export default async function PhotoDetailPage({ params }: Props) {
  const { slug } = await params;
  const photo = await apiGet(`/photography/photos/${slug}`, {
    schema: PhotoSchema,
    tags: [`photo:${slug}`],
    revalidate: 3600,
  });

  return (
    <article className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24">
      <h1 className="font-serif text-4xl font-medium tracking-[-0.02em]">{photo.title}</h1>
      {photo.location_name ? (
        <p className="mt-2 text-xs uppercase tracking-wider text-fg-muted">
          {photo.location_name}
        </p>
      ) : null}

      <figure className="mt-8 border border-border">
        <ResponsiveImage media={photo.media} alt={photo.alt_text} priority />
        {photo.caption ? (
          <figcaption className="p-4 text-sm text-fg-secondary">{photo.caption}</figcaption>
        ) : null}
      </figure>
    </article>
  );
}
