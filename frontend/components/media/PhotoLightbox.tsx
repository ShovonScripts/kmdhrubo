'use client';

import Link from 'next/link';
import {
  ArrowUpRight,
  Camera,
  ChevronLeft,
  ChevronRight,
  MapPin,
  X,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { PhotoDto } from '@/lib/api/schemas';

type Props = {
  photos: PhotoDto[];
};

function formatPhotoDate(value: string | null | undefined): string | null {
  if (!value) return null;
  const parsed = new Date(value);
  if (Number.isNaN(parsed.getTime())) return null;
  return parsed.toLocaleDateString('en-US', { year: 'numeric', month: 'short' });
}

function formatExifSummary(exif: Record<string, unknown> | undefined): string[] {
  if (!exif) return [];
  const keys = ['camera', 'lens', 'focal_length', 'aperture', 'shutter_speed', 'iso'];
  const items: string[] = [];
  for (const key of keys) {
    const val = exif[key];
    if (typeof val === 'string' && val.trim() !== '') {
      items.push(key === 'iso' ? `ISO ${val}` : val);
    } else if (typeof val === 'number') {
      items.push(key === 'iso' ? `ISO ${val}` : String(val));
    }
  }
  return items.slice(0, 4);
}

export function PhotoLightbox({ photos }: Props) {
  const [selectedAlbum, setSelectedAlbum] = useState<string>('all');
  const [activeIndex, setActiveIndex] = useState<number | null>(null);
  const triggerRef = useRef<HTMLButtonElement | null>(null);

  const albumOptions = useMemo(() => {
    const map = new Map<string, string>();
    for (const photo of photos) {
      if (photo.album?.slug && photo.album?.title) {
        map.set(photo.album.slug, photo.album.title);
      }
    }
    return Array.from(map.entries()).map(([slug, title]) => ({ slug, title }));
  }, [photos]);

  const filteredPhotos = useMemo(() => {
    if (selectedAlbum === 'all') return photos;
    return photos.filter((p) => p.album?.slug === selectedAlbum);
  }, [photos, selectedAlbum]);

  const close = useCallback(() => {
    setActiveIndex(null);
    triggerRef.current?.focus();
  }, []);

  const prev = useCallback(() => {
    setActiveIndex((i) =>
      i === null ? null : (i - 1 + filteredPhotos.length) % filteredPhotos.length,
    );
  }, [filteredPhotos.length]);

  const next = useCallback(() => {
    setActiveIndex((i) => (i === null ? null : (i + 1) % filteredPhotos.length));
  }, [filteredPhotos.length]);

  useEffect(() => {
    if (activeIndex === null) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') prev();
      if (e.key === 'ArrowRight') next();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [activeIndex, close, prev, next]);

  const activePhoto = activeIndex !== null ? filteredPhotos[activeIndex] : null;
  const activeExif = activePhoto ? formatExifSummary(activePhoto.exif) : [];

  return (
    <>
      {albumOptions.length > 0 ? (
        <div className="mb-7 flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by album">
            <button
              type="button"
              role="tab"
              aria-selected={selectedAlbum === 'all'}
              onClick={() => {
                setSelectedAlbum('all');
                setActiveIndex(null);
              }}
              className={
                selectedAlbum === 'all'
                  ? 'inline-flex h-8 items-center rounded-full border border-inverse-bg bg-inverse-bg px-3.5 text-xs font-medium text-inverse-fg transition-all duration-200'
                  : 'inline-flex h-8 items-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-xs font-medium text-fg-secondary transition-all duration-200 hover:border-[var(--glass-border-hover)] hover:text-fg'
              }
            >
              All Frames
            </button>
            {albumOptions.map((album) => {
              const active = selectedAlbum === album.slug;
              return (
                <button
                  key={album.slug}
                  type="button"
                  role="tab"
                  aria-selected={active}
                  onClick={() => {
                    setSelectedAlbum(album.slug);
                    setActiveIndex(null);
                  }}
                  className={
                    active
                      ? 'inline-flex h-8 items-center rounded-full border border-inverse-bg bg-inverse-bg px-3.5 text-xs font-medium text-inverse-fg transition-all duration-200'
                      : 'inline-flex h-8 items-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-xs font-medium text-fg-secondary transition-all duration-200 hover:border-[var(--glass-border-hover)] hover:text-fg'
                  }
                >
                  {album.title}
                </button>
              );
            })}
          </div>
          <span className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted tabular-nums">
            {filteredPhotos.length} {filteredPhotos.length === 1 ? 'frame' : 'frames'}
          </span>
        </div>
      ) : null}

      <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        {filteredPhotos.map((photo, idx) => {
          const dateLabel = formatPhotoDate(photo.taken_at);
          return (
            <button
              key={photo.slug}
              type="button"
              onClick={(e) => {
                triggerRef.current = e.currentTarget;
                setActiveIndex(idx);
              }}
              className="kmd-glass kmd-card-hover kmd-reveal group flex flex-col overflow-hidden rounded-2xl text-left focus-visible:outline-2"
            >
              <div className="relative overflow-hidden border-b border-[var(--glass-border)]">
                <ResponsiveImage
                  media={photo.media}
                  alt={photo.alt_text}
                  sizes="(max-width: 768px) 100vw, 400px"
                  className="aspect-3/2 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
                />
                {photo.album?.title ? (
                  <span className="pointer-events-none absolute top-3 left-3 rounded-full border border-white/20 bg-black/55 px-2.5 py-0.5 text-[11px] font-medium text-white opacity-0 backdrop-blur-md transition-opacity duration-200 group-hover:opacity-100">
                    {photo.album.title}
                  </span>
                ) : null}
              </div>

              <div className="flex flex-1 flex-col justify-between p-4">
                <p className="font-serif text-base font-medium leading-snug text-fg">
                  {photo.title}
                </p>
                {photo.location_name || dateLabel ? (
                  <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-fg-muted">
                    {photo.location_name ? (
                      <span className="inline-flex items-center gap-1">
                        <MapPin className="h-3 w-3 shrink-0" aria-hidden="true" />
                        <span>{photo.location_name}</span>
                      </span>
                    ) : null}
                    {dateLabel ? (
                      <span className="font-mono text-[11px] tabular-nums">{dateLabel}</span>
                    ) : null}
                  </div>
                ) : null}
              </div>
            </button>
          );
        })}
      </div>

      {activePhoto ? (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={activePhoto.title}
          className="kmd-modal-enter fixed inset-0 z-50 flex flex-col justify-between bg-overlay p-4 text-white backdrop-blur-xl md:p-8"
        >
          <div className="flex items-center justify-between gap-4">
            <span className="rounded-full border border-white/20 bg-black/45 px-3 py-1 font-mono text-xs tracking-wider backdrop-blur-md tabular-nums">
              {activeIndex !== null ? activeIndex + 1 : 1} / {filteredPhotos.length}
            </span>
            <div className="flex items-center gap-2">
              <Link
                href={`/photography/photos/${activePhoto.slug}`}
                onClick={() => setActiveIndex(null)}
                className="inline-flex h-10 items-center gap-1.5 rounded-full border border-white/25 bg-black/45 px-4 text-xs font-medium text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:bg-black/80"
              >
                <span>Photo Page</span>
                <ArrowUpRight className="h-3.5 w-3.5" aria-hidden="true" />
              </Link>
              <button
                type="button"
                onClick={close}
                aria-label="Close lightbox"
                className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
              >
                <X className="h-5 w-5" strokeWidth={1.5} />
              </button>
            </div>
          </div>

          <div className="relative mx-auto flex max-h-[70vh] max-w-5xl items-center justify-center gap-3 md:gap-4">
            <button
              type="button"
              onClick={prev}
              aria-label="Previous photo"
              className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
            >
              <ChevronLeft className="h-5 w-5" strokeWidth={1.5} />
            </button>

            <div className="max-h-[70vh] overflow-hidden rounded-xl border border-white/15 shadow-2xl">
              <ResponsiveImage
                media={activePhoto.media}
                alt={activePhoto.alt_text}
                sizes="90vw"
                className="max-h-[70vh] w-auto object-contain"
              />
            </div>

            <button
              type="button"
              onClick={next}
              aria-label="Next photo"
              className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
            >
              <ChevronRight className="h-5 w-5" strokeWidth={1.5} />
            </button>
          </div>

          <div className="mx-auto flex w-full max-w-4xl flex-col items-center gap-2 text-center">
            <p className="font-serif text-lg font-medium text-white md:text-xl">
              {activePhoto.title}
            </p>
            {activePhoto.caption ? (
              <p className="max-w-2xl text-xs leading-relaxed text-white/75 md:text-sm">
                {activePhoto.caption}
              </p>
            ) : null}
            <div className="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs text-white/65">
              {activePhoto.location_name ? <span>{activePhoto.location_name}</span> : null}
              {formatPhotoDate(activePhoto.taken_at) ? (
                <span className="font-mono">{formatPhotoDate(activePhoto.taken_at)}</span>
              ) : null}
              {activePhoto.credit ? <span>© {activePhoto.credit}</span> : null}
              {activeExif.length > 0 ? (
                <span className="inline-flex items-center gap-1.5 font-mono text-[11px] text-white/75">
                  <Camera className="h-3 w-3" aria-hidden="true" />
                  <span>{activeExif.join(' · ')}</span>
                </span>
              ) : null}
            </div>
          </div>
        </div>
      ) : null}
    </>
  );
}
