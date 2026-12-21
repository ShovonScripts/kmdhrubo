'use client';

import { ArrowRight, ArrowUpRight, ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import Link from 'next/link';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { HeroSlideDto } from '@/lib/api/schemas';

type Props = {
  slides: HeroSlideDto[];
  autoplay?: boolean;
  interval?: number;
  aspect?: 'cinema' | 'wide' | 'tall';
  transition?: 'fade' | 'slide' | 'zoom';
};

const heightClasses: Record<NonNullable<Props['aspect']>, string> = {
  cinema: 'aspect-[16/7] min-h-[380px] max-h-[620px]',
  wide: 'aspect-[16/9] min-h-[420px] max-h-[780px]',
  tall: 'h-[78vh] min-h-[520px] max-h-[860px]',
};

const overlayClasses: Record<NonNullable<HeroSlideDto['overlay']>, string> = {
  none: 'bg-transparent',
  light: 'bg-gradient-to-t from-black/55 via-black/20 to-black/25',
  balanced: 'bg-gradient-to-t from-black/80 via-black/40 to-black/30',
  strong: 'bg-gradient-to-t from-black/92 via-black/62 to-black/45',
};

function SlideAction({
  label,
  url,
  openInNewTab,
  primary = true,
}: {
  label: string;
  url: string;
  openInNewTab?: boolean;
  primary?: boolean;
}) {
  const isExternal = /^https?:\/\//i.test(url);
  const className = primary
    ? 'group inline-flex h-11 items-center gap-2 rounded-full border border-white/85 bg-white px-6 text-sm font-medium text-neutral-950 transition-all duration-200 hover:bg-neutral-200'
    : 'inline-flex h-11 items-center gap-2 rounded-full border border-white/35 bg-white/10 px-6 text-sm font-medium text-white backdrop-blur-md transition-all duration-200 hover:border-white/60 hover:bg-white/20';

  const Icon = isExternal ? ArrowUpRight : ArrowRight;

  if (isExternal || openInNewTab) {
    return (
      <a
        href={url}
        target={openInNewTab ? '_blank' : undefined}
        rel={openInNewTab ? 'noopener noreferrer' : undefined}
        className={className}
      >
        <span>{label}</span>
        <Icon className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" strokeWidth={1.7} aria-hidden="true" />
      </a>
    );
  }

  return (
    <Link href={url} className={className}>
      <span>{label}</span>
      <Icon className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" strokeWidth={1.7} aria-hidden="true" />
    </Link>
  );
}

function SlideGraphicCopy({
  slide,
  index,
  total,
}: {
  slide: HeroSlideDto;
  index: number;
  total: number;
}) {
  const hasAnyCopy = Boolean(
    slide.eyebrow ||
      slide.meta ||
      slide.headline ||
      slide.subtitle ||
      (slide.cta_label && slide.cta_url) ||
      (slide.secondary_cta_label && slide.secondary_cta_url),
  );
  if (!hasAnyCopy) return null;

  const align = slide.text_align ?? 'left';
  const style = slide.text_style ?? 'editorial-serif';
  const alignWrapper =
    align === 'center'
      ? 'items-center text-center mx-auto'
      : align === 'right'
        ? 'items-end text-right ml-auto'
        : 'items-start text-left';
  const justifyActions =
    align === 'center' ? 'justify-center' : align === 'right' ? 'justify-end' : 'justify-start';

  const eyebrowNode = slide.eyebrow ? (
    <span className="inline-flex items-center gap-2 rounded-full border border-white/30 bg-black/30 px-3.5 py-1 font-mono text-[11px] font-medium uppercase tracking-[0.16em] text-white/95 backdrop-blur-md">
      <span className="h-1.5 w-1.5 rounded-full bg-white" aria-hidden="true" />
      <span>{slide.eyebrow}</span>
    </span>
  ) : null;

  const actionsNode =
    (slide.cta_label && slide.cta_url) || (slide.secondary_cta_label && slide.secondary_cta_url) ? (
      <div className={`mt-7 flex flex-wrap gap-3 ${justifyActions}`}>
        {slide.cta_label && slide.cta_url ? (
          <SlideAction
            label={slide.cta_label}
            url={slide.cta_url}
            openInNewTab={slide.open_in_new_tab}
            primary
          />
        ) : null}
        {slide.secondary_cta_label && slide.secondary_cta_url ? (
          <SlideAction
            label={slide.secondary_cta_label}
            url={slide.secondary_cta_url}
            openInNewTab={slide.open_in_new_tab}
            primary={false}
          />
        ) : null}
      </div>
    ) : null;

  return (
    <div className="relative z-10 mx-auto flex h-full w-full max-w-[1440px] flex-col justify-between px-5 py-7 sm:px-8 sm:py-10 md:px-12 md:py-12 xl:px-16">
      {/* Top editorial frame rule */}
      <div className="flex items-center justify-between gap-4 font-mono text-[10px] uppercase tracking-[0.2em] text-white/75 sm:text-[11px]">
        <span>{total > 1 ? `ISSUE ${String(index + 1).padStart(2, '0')} / ${String(total).padStart(2, '0')}` : 'COVER'}</span>
        {slide.meta ? <span>{slide.meta}</span> : null}
      </div>

      {/* Graphic center/bottom copy block */}
      <div className={`my-auto flex w-full max-w-4xl flex-col py-6 ${alignWrapper}`}>
        {style === 'glass-card' ? (
          <div className={`flex w-full max-w-2xl flex-col rounded-3xl border border-white/25 bg-black/40 p-6 backdrop-blur-xl sm:p-9 md:p-11 ${alignWrapper}`}>
            {eyebrowNode}
            {slide.headline ? (
              <h1 className="mt-4 font-serif text-3xl font-medium leading-[1.04] tracking-[-0.025em] text-white drop-shadow-sm sm:text-5xl md:text-6xl">
                {slide.headline}
              </h1>
            ) : null}
            {slide.subtitle ? (
              <p className="mt-4 max-w-[52ch] text-sm leading-relaxed text-white/85 sm:text-base md:text-lg">
                {slide.subtitle}
              </p>
            ) : null}
            {actionsNode}
          </div>
        ) : style === 'bold-poster' ? (
          <div className={`flex w-full flex-col ${alignWrapper}`}>
            {eyebrowNode}
            {slide.headline ? (
              <h1 className="mt-4 font-sans text-4xl font-bold uppercase leading-[0.94] tracking-[-0.04em] text-white drop-shadow-[0_6px_30px_rgba(0,0,0,0.45)] sm:text-6xl md:text-7xl lg:text-[5.25rem]">
                {slide.headline}
              </h1>
            ) : null}
            <div className="mt-5 h-[2px] w-16 bg-white/85" aria-hidden="true" />
            {slide.subtitle ? (
              <p className="mt-4 max-w-[52ch] text-sm font-medium tracking-[0.01em] text-white/90 drop-shadow-sm sm:text-base md:text-lg">
                {slide.subtitle}
              </p>
            ) : null}
            {actionsNode}
          </div>
        ) : style === 'minimal-corner' ? (
          <div className={`mt-auto flex w-full max-w-xl flex-col border-l-2 border-white/80 pl-5 sm:pl-6 ${align === 'right' ? 'ml-auto border-l-0 border-r-2 pl-0 pr-5 text-right items-end sm:pr-6' : align === 'center' ? 'mx-auto border-l-0 pl-0 text-center items-center' : ''}`}>
            {eyebrowNode}
            {slide.headline ? (
              <h1 className="mt-3 font-serif text-3xl font-medium leading-[1.08] tracking-[-0.02em] text-white sm:text-4xl md:text-5xl">
                {slide.headline}
              </h1>
            ) : null}
            {slide.subtitle ? (
              <p className="mt-2.5 max-w-[46ch] text-sm leading-relaxed text-white/85 sm:text-base">
                {slide.subtitle}
              </p>
            ) : null}
            {actionsNode}
          </div>
        ) : (
          /* editorial-serif (default) */
          <div className={`flex w-full flex-col ${alignWrapper}`}>
            {eyebrowNode}
            {slide.headline ? (
              <h1 className="mt-4 font-serif text-4xl font-medium leading-[1.02] tracking-[-0.028em] text-white drop-shadow-[0_4px_24px_rgba(0,0,0,0.4)] sm:text-5xl md:text-6xl lg:text-[4.65rem]">
                {slide.headline}
              </h1>
            ) : null}
            {slide.subtitle ? (
              <p className="mt-4 max-w-[54ch] font-serif text-lg leading-[1.5] text-white/90 drop-shadow-sm sm:text-xl md:text-2xl">
                {slide.subtitle}
              </p>
            ) : null}
            {actionsNode}
          </div>
        )}
      </div>

      {/* Bottom spacer for controls */}
      <div className={total > 1 ? 'h-8' : 'h-0'} aria-hidden="true" />
    </div>
  );
}

export function CoverSlider({
  slides,
  autoplay = true,
  interval = 6000,
  aspect = 'wide',
  transition = 'fade',
}: Props) {
  const total = slides.length;
  const [active, setActive] = useState(0);
  const [paused, setPaused] = useState(false);
  const touchStartX = useRef<number | null>(null);

  const safeActive = total > 0 ? active % total : 0;

  const goNext = useCallback(() => {
    if (total <= 1) return;
    setActive((i) => (i + 1) % total);
  }, [total]);

  const goPrev = useCallback(() => {
    if (total <= 1) return;
    setActive((i) => (i - 1 + total) % total);
  }, [total]);

  useEffect(() => {
    if (!autoplay || paused || total <= 1) return;
    const id = window.setInterval(goNext, Math.max(2500, interval));
    return () => window.clearInterval(id);
  }, [autoplay, paused, total, interval, goNext]);

  if (total === 0) {
    return null;
  }

  const heightClass = heightClasses[aspect] ?? heightClasses.wide;

  const handleTouchStart = (e: React.TouchEvent<HTMLElement>) => {
    touchStartX.current = e.touches[0]?.clientX ?? null;
  };

  const handleTouchEnd = (e: React.TouchEvent<HTMLElement>) => {
    if (touchStartX.current === null || total <= 1) return;
    const endX = e.changedTouches[0]?.clientX ?? touchStartX.current;
    const delta = touchStartX.current - endX;
    touchStartX.current = null;
    if (Math.abs(delta) > 48) {
      if (delta > 0) goNext();
      else goPrev();
    }
  };

  return (
    <section
      aria-roledescription="carousel"
      aria-label="Featured covers"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onTouchStart={handleTouchStart}
      onTouchEnd={handleTouchEnd}
      className={`relative w-full overflow-hidden border-b border-border/70 bg-neutral-950 ${heightClass}`}
    >
      {transition === 'slide' ? (
        <div
          className="flex h-full w-full transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]"
          style={{ transform: `translateX(-${safeActive * 100}%)` }}
        >
          {slides.map((slide, idx) => (
            <div key={`${slide.image.id}-${idx}`} className="relative h-full w-full shrink-0 overflow-hidden">
              <ResponsiveImage
                media={slide.image}
                alt={slide.alt_text || slide.headline || slide.image.alt || `Cover slide ${idx + 1}`}
                sizes="100vw"
                priority={idx === 0}
                className="absolute inset-0 h-full w-full object-cover"
              />
              {slide.overlay !== 'none' ? (
                <div
                  className={`pointer-events-none absolute inset-0 ${overlayClasses[slide.overlay ?? 'balanced']}`}
                  aria-hidden="true"
                />
              ) : null}
              <SlideGraphicCopy slide={slide} index={idx} total={total} />
            </div>
          ))}
        </div>
      ) : (
        slides.map((slide, idx) => {
          const isCurrent = idx === safeActive;
          const imgAnimClass =
            transition === 'zoom'
              ? isCurrent
                ? 'scale-100 opacity-100'
                : 'scale-105 opacity-0'
              : isCurrent
                ? 'scale-[1.03]'
                : 'scale-100';

          return (
            <div
              key={`${slide.image.id}-${idx}`}
              aria-hidden={!isCurrent}
              className={`absolute inset-0 h-full w-full transition-opacity duration-700 ease-out ${
                isCurrent ? 'z-10 opacity-100' : 'pointer-events-none z-0 opacity-0'
              }`}
            >
              <ResponsiveImage
                media={slide.image}
                alt={slide.alt_text || slide.headline || slide.image.alt || `Cover slide ${idx + 1}`}
                sizes="100vw"
                priority={idx === 0}
                className={`absolute inset-0 h-full w-full object-cover transition-transform duration-[6000ms] ease-out ${imgAnimClass}`}
              />
              {slide.overlay !== 'none' ? (
                <div
                  className={`pointer-events-none absolute inset-0 ${overlayClasses[slide.overlay ?? 'balanced']}`}
                  aria-hidden="true"
                />
              ) : null}
              <SlideGraphicCopy slide={slide} index={idx} total={total} />
            </div>
          );
        })
      )}

      {/* Subtle architectural corner gradient vignette */}
      <div
        className="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-28 bg-gradient-to-t from-black/55 to-transparent"
        aria-hidden="true"
      />

      {/* Navigation controls (only when 2+ slides) */}
      {total > 1 ? (
        <>
          <button
            type="button"
            onClick={goPrev}
            aria-label="Previous slide"
            className="absolute left-3 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-black/35 text-white backdrop-blur-md transition-all duration-200 hover:scale-105 hover:bg-black/65 md:left-6 md:inline-flex"
          >
            <ChevronLeft className="h-5 w-5" strokeWidth={1.7} />
          </button>
          <button
            type="button"
            onClick={goNext}
            aria-label="Next slide"
            className="absolute right-3 top-1/2 z-20 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-black/35 text-white backdrop-blur-md transition-all duration-200 hover:scale-105 hover:bg-black/65 md:right-6 md:inline-flex"
          >
            <ChevronRight className="h-5 w-5" strokeWidth={1.7} />
          </button>

          <div className="absolute inset-x-0 bottom-5 z-20 mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-5 sm:px-8 md:bottom-7 md:px-12 xl:px-16">
            <div className="flex items-center gap-2" role="tablist" aria-label="Slide selector">
              {slides.map((s, idx) => {
                const isActive = idx === safeActive;
                return (
                  <button
                    key={`dot-${s.image.id}-${idx}`}
                    type="button"
                    role="tab"
                    aria-selected={isActive}
                    aria-label={`Go to slide ${idx + 1}`}
                    onClick={() => setActive(idx)}
                    className={`h-1.5 rounded-full transition-all duration-300 ${
                      isActive ? 'w-10 bg-white' : 'w-2.5 bg-white/40 hover:bg-white/75'
                    }`}
                  />
                );
              })}
            </div>

            <div className="flex items-center gap-2.5">
              <span className="font-mono text-[11px] tabular-nums tracking-[0.14em] text-white/80">
                {String(safeActive + 1).padStart(2, '0')} / {String(total).padStart(2, '0')}
              </span>
              {autoplay ? (
                <button
                  type="button"
                  onClick={() => setPaused((p) => !p)}
                  aria-label={paused ? 'Play slideshow' : 'Pause slideshow'}
                  className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-white/25 bg-black/35 text-white backdrop-blur-md transition-colors hover:bg-black/65"
                >
                  {paused ? (
                    <Play className="h-3.5 w-3.5" strokeWidth={1.8} />
                  ) : (
                    <Pause className="h-3.5 w-3.5" strokeWidth={1.8} />
                  )}
                </button>
              ) : null}
            </div>
          </div>
        </>
      ) : null}
    </section>
  );
}
