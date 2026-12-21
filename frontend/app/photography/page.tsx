import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowUpRight, Calendar, Camera, MapPin } from 'lucide-react';
import { z } from 'zod';
import { BannerSlot } from '@/components/common/BannerSlot';
import { PhotoLightbox } from '@/components/media/PhotoLightbox';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { getBanner } from '@/lib/api/banners';
import { apiGet, apiGetPaginated } from '@/lib/api/client';
import { AlbumSummarySchema, PhotoSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Photography',
  description: 'Documentary, street, and editorial photography.',
};

function formatAlbumDate(value: string | null | undefined): string | null {
  if (!value) return null;
  const parsed = new Date(value);
  if (Number.isNaN(parsed.getTime())) return null;
  return parsed.toLocaleDateString('en-US', { year: 'numeric', month: 'short' });
}

export default async function PhotographyPage() {
  const [albums, { data: photos }, banner] = await Promise.all([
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
    getBanner('page_photography'),
  ]);

  return (
    <section className="mx-auto max-w-[1440px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      {/* Editorial Masthead */}
      <header className="border-b border-border pb-10">
        <div className="kmd-stagger-1 flex flex-wrap items-center justify-between gap-4">
          <div className="inline-flex items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-fg-muted">
            <span className="h-1.5 w-1.5 rounded-full bg-fg" aria-hidden="true" />
            <span>Visual Journalism</span>
          </div>
          <div className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted tabular-nums">
            {albums.length} {albums.length === 1 ? 'Album' : 'Albums'} · {photos.length}{' '}
            {photos.length === 1 ? 'Frame' : 'Frames'}
          </div>
        </div>

        <h1 className="kmd-stagger-2 mt-4 font-serif text-4xl font-medium tracking-[-0.025em] text-fg md:text-5xl">
          Photography
        </h1>
        <p className="kmd-stagger-2 mt-4 max-w-2xl text-base leading-relaxed text-fg-secondary">
          Documentary, street, and editorial photography—fieldwork dispatches, urban studies, and curated visual essays.
        </p>
      </header>

      {/* Curated Albums */}
      {albums.length > 0 ? (
        <div className="mt-14">
          <div className="kmd-stagger-2 flex items-baseline justify-between gap-4">
            <h2 className="font-mono text-xs font-medium uppercase tracking-[0.1em] text-fg-muted">
              Curated Albums
            </h2>
            <span className="font-mono text-[11px] text-fg-muted tabular-nums">
              {String(albums.length).padStart(2, '0')} series
            </span>
          </div>

          <div className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {albums.map((album) => {
              const eventDate = formatAlbumDate(album.event_date);
              return (
                <Link
                  key={album.slug}
                  href={`/photography/albums/${album.slug}`}
                  className="kmd-glass kmd-card-hover kmd-reveal group flex flex-col overflow-hidden rounded-2xl"
                >
                  <div className="relative overflow-hidden border-b border-[var(--glass-border)] bg-surface">
                    {album.cover ? (
                      <ResponsiveImage
                        media={album.cover}
                        alt={album.title}
                        sizes="(max-width: 768px) 100vw, 440px"
                        className="aspect-3/2 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
                      />
                    ) : (
                      <div className="flex aspect-3/2 w-full items-center justify-center text-fg-muted">
                        <Camera className="h-7 w-7 opacity-40" strokeWidth={1.25} aria-hidden="true" />
                      </div>
                    )}
                    <span className="absolute right-3 bottom-3 rounded-full border border-white/20 bg-black/60 px-2.5 py-0.5 font-mono text-[11px] text-white backdrop-blur-md tabular-nums">
                      {album.photos_count} {album.photos_count === 1 ? 'photo' : 'photos'}
                    </span>
                  </div>

                  <div className="flex flex-1 flex-col justify-between p-5">
                    <div>
                      <div className="flex items-start justify-between gap-2">
                        <h3 className="font-serif text-xl font-medium leading-snug text-fg decoration-1 underline-offset-4 group-hover:underline">
                          {album.title}
                        </h3>
                        <ArrowUpRight
                          className="mt-1 h-4 w-4 shrink-0 text-fg-muted transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                          aria-hidden="true"
                        />
                      </div>
                      {album.description ? (
                        <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-fg-secondary">
                          {album.description}
                        </p>
                      ) : null}
                    </div>

                    {album.location_name || eventDate ? (
                      <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-[var(--glass-border)] pt-3 text-xs text-fg-muted">
                        {album.location_name ? (
                          <span className="inline-flex items-center gap-1.5">
                            <MapPin className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>{album.location_name}</span>
                          </span>
                        ) : null}
                        {eventDate ? (
                          <span className="inline-flex items-center gap-1.5 font-mono text-[11px] tabular-nums">
                            <Calendar className="h-3 w-3 shrink-0" aria-hidden="true" />
                            <span>{eventDate}</span>
                          </span>
                        ) : null}
                      </div>
                    ) : null}
                  </div>
                </Link>
              );
            })}
          </div>
        </div>
      ) : null}

      {/* Gallery */}
      <div className="mt-16">
        <div className="kmd-stagger-3 mb-6 flex items-baseline justify-between gap-4">
          <h2 className="font-mono text-xs font-medium uppercase tracking-[0.1em] text-fg-muted">
            Archive Gallery
          </h2>
        </div>

        {photos.length === 0 ? (
          <div className="kmd-glass kmd-stagger-3 flex flex-col items-start gap-2 rounded-2xl p-8">
            <Camera className="h-6 w-6 text-fg-muted" strokeWidth={1.5} aria-hidden="true" />
            <p className="font-serif text-lg text-fg">No photographs published yet</p>
            <p className="text-sm text-fg-muted">
              New visual dispatches and albums will appear here once published.
            </p>
          </div>
        ) : (
          <PhotoLightbox photos={photos} />
        )}
      </div>
    </section>
  );
}
