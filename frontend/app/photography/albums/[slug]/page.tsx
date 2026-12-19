import type { Metadata } from 'next';
import { PhotoLightbox } from '@/components/media/PhotoLightbox';
import { apiGet } from '@/lib/api/client';
import { AlbumDetailSchema } from '@/lib/api/schemas';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const album = await apiGet(`/photography/albums/${slug}`, {
    schema: AlbumDetailSchema,
    tags: [`album:${slug}`],
    revalidate: 3600,
  });

  return {
    title: album.title,
    description: album.description ?? undefined,
  };
}

export default async function AlbumDetailPage({ params }: Props) {
  const { slug } = await params;
  const album = await apiGet(`/photography/albums/${slug}`, {
    schema: AlbumDetailSchema,
    tags: [`album:${slug}`],
    revalidate: 3600,
  });

  return (
    <section className="mx-auto max-w-[1440px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Album {album.event_date ? `· ${album.event_date}` : ''}
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        {album.title}
      </h1>
      {album.description ? (
        <p className="kmd-stagger-3 mt-4 max-w-[60ch] text-fg-secondary">{album.description}</p>
      ) : null}

      <div className="mt-12">
        <PhotoLightbox photos={album.photos} />
      </div>
    </section>
  );
}
