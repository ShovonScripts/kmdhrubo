import type { Metadata } from 'next';
import Link from 'next/link';
import { z } from 'zod';
import { PhotoLightbox } from '@/components/media/PhotoLightbox';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { apiGet, apiGetPaginated } from '@/lib/api/client';
import { AlbumSummarySchema, PhotoSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Photography',
  description: 'Documentary, street, and editorial photography.',
};

export default async function PhotographyPage() {
  const [albums, { data: photos }] = await Promise.all([
    apiGet('/photography/albums', {
      schema: z.array(AlbumSummarySchema),
      tags: ['photography'],
      revalidate: 300,
    }),
    apiGetPaginated('/photography/photos', PhotoSchema, {
      tags: ['photography'],
      revalidate: 300,
      params: { per_page: 24 },
    }),
  ]);

  return (
    <section className="mx-auto max-w-[1440px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Visual Journalism
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Photography
      </h1>

      {albums.length > 0 ? (
        <div className="mt-12">
          <h2 className="kmd-stagger-2 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
            Albums
          </h2>
          <div className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {albums.map((album) => (
              <Link
                key={album.slug}
                href={`/photography/albums/${album.slug}`}
                className="kmd-glass kmd-card-hover kmd-reveal group rounded-xl p-4"
              >
                {album.cover ? (
                  <div className="mb-3 overflow-hidden rounded-lg border border-[var(--glass-border)]">
                    <ResponsiveImage
                      media={album.cover}
                      alt={album.title}
                      className="aspect-3/2 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
                    />
                  </div>
                ) : null}
                <h3 className="font-serif text-xl font-medium text-fg">{album.title}</h3>
                <p className="mt-1 text-xs tabular-nums text-fg-muted">{album.photos_count} photos</p>
              </Link>
            ))}
          </div>
        </div>
      ) : null}

      <div className="mt-16">
        <h2 className="kmd-stagger-3 mb-6 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
          Gallery
        </h2>
        {photos.length === 0 ? (
          <div className="kmd-glass kmd-stagger-3 rounded-xl p-8">
            <p className="text-sm text-fg-muted">Nothing published here yet.</p>
          </div>
        ) : (
          <PhotoLightbox photos={photos} />
        )}
      </div>
    </section>
  );
}
