'use client';

import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { PhotoDto } from '@/lib/api/schemas';

type Props = {
  photos: PhotoDto[];
};

export function PhotoLightbox({ photos }: Props) {
  const [activeIndex, setActiveIndex] = useState<number | null>(null);
  const triggerRef = useRef<HTMLButtonElement | null>(null);

  const close = useCallback(() => {
    setActiveIndex(null);
    triggerRef.current?.focus();
  }, []);

  const prev = useCallback(() => {
    setActiveIndex((i) => (i === null ? null : (i - 1 + photos.length) % photos.length));
  }, [photos.length]);

  const next = useCallback(() => {
    setActiveIndex((i) => (i === null ? null : (i + 1) % photos.length));
  }, [photos.length]);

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

  const activePhoto = activeIndex !== null ? photos[activeIndex] : null;

  return (
    <>
      <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        {photos.map((photo, idx) => (
          <button
            key={photo.slug}
            type="button"
            onClick={(e) => {
              triggerRef.current = e.currentTarget;
              setActiveIndex(idx);
            }}
            className="kmd-glass kmd-card-hover kmd-reveal group overflow-hidden rounded-xl text-left focus-visible:outline-2"
          >
            <div className="overflow-hidden">
              <ResponsiveImage
                media={photo.media}
                alt={photo.alt_text}
                sizes="(max-width: 768px) 100vw, 400px"
                className="aspect-3/2 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
              />
            </div>
            <div className="p-4">
              <p className="font-serif text-base font-medium text-fg">{photo.title}</p>
              {photo.location_name ? (
                <p className="mt-1 text-xs text-fg-muted">{photo.location_name}</p>
              ) : null}
            </div>
          </button>
        ))}
      </div>

      {activePhoto ? (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={activePhoto.title}
          className="kmd-modal-enter fixed inset-0 z-50 flex flex-col justify-between bg-overlay p-4 text-white backdrop-blur-xl md:p-8"
        >
          <div className="flex items-center justify-between">
            <span className="rounded-full border border-white/20 bg-black/45 px-3 py-1 text-xs uppercase tracking-wider backdrop-blur-md">
              {activeIndex !== null ? activeIndex + 1 : 1} / {photos.length}
            </span>
            <button
              type="button"
              onClick={close}
              aria-label="Close lightbox"
              className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
            >
              <X className="h-5 w-5" strokeWidth={1.5} />
            </button>
          </div>

          <div className="relative mx-auto flex max-h-[75vh] max-w-5xl items-center justify-center gap-4">
            <button
              type="button"
              onClick={prev}
              aria-label="Previous photo"
              className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
            >
              <ChevronLeft className="h-5 w-5" strokeWidth={1.5} />
            </button>

            <div className="max-h-[75vh] overflow-hidden rounded-xl border border-white/15 shadow-2xl">
              <ResponsiveImage
                media={activePhoto.media}
                alt={activePhoto.alt_text}
                sizes="90vw"
                className="max-h-[75vh] w-auto object-contain"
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

          <div className="mx-auto max-w-2xl text-center">
            <p className="font-serif text-lg">{activePhoto.title}</p>
            {activePhoto.caption ? (
              <p className="mt-1 text-xs text-white/80">{activePhoto.caption}</p>
            ) : null}
          </div>
        </div>
      ) : null}
    </>
  );
}
