import { ArrowUpRight } from 'lucide-react';
import Link from 'next/link';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { BannerSlotDto } from '@/lib/api/schemas';

type Props = {
  banner: BannerSlotDto | null | undefined;
  variant?: 'section' | 'page-header';
  className?: string;
};

const overlayClassMap: Record<NonNullable<BannerSlotDto['overlay']>, string> = {
  none: 'bg-transparent',
  light: 'bg-gradient-to-t from-black/55 via-black/25 to-black/10',
  medium: 'bg-gradient-to-t from-black/75 via-black/45 to-black/25',
  strong: 'bg-gradient-to-t from-black/88 via-black/68 to-black/45',
};

export function BannerSlot({ banner, variant = 'section', className = '' }: Props) {
  if (!banner || !banner.enabled || (!banner.image && !banner.title && !banner.subtitle)) {
    return null;
  }

  const hasImage = Boolean(banner.image);
  const overlayClass = overlayClassMap[banner.overlay ?? 'medium'] ?? overlayClassMap.medium;
  const linkUrl = banner.link_url?.trim() || null;
  const isExternal = linkUrl ? /^https?:\/\//i.test(linkUrl) : false;
  const openInNewTab = Boolean(banner.open_in_new_tab);
  const hasCopy = Boolean(banner.eyebrow || banner.title || banner.subtitle || banner.cta_label);
  const heightClass =
    variant === 'page-header'
      ? 'min-h-[200px] sm:min-h-[240px] md:min-h-[280px]'
      : 'min-h-[220px] sm:min-h-[260px] md:min-h-[320px]';

  const inner = (
    <div
      className={`group relative overflow-hidden rounded-2xl border border-[var(--glass-border)] ${heightClass} ${
        hasImage ? 'bg-neutral-950' : 'kmd-glass'
      }`}
    >
      {banner.image ? (
        <>
          <ResponsiveImage
            media={banner.image}
            alt={banner.alt_text || banner.title || banner.image.alt || 'Banner'}
            sizes="(max-width: 1200px) 100vw, 1200px"
            priority={variant === 'page-header'}
            className="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-[var(--ease-out)] group-hover:scale-[1.03]"
          />
          {banner.overlay !== 'none' ? (
            <div className={`pointer-events-none absolute inset-0 ${overlayClass}`} aria-hidden="true" />
          ) : null}
        </>
      ) : null}

      {hasCopy ? (
        <div
          className={`relative z-10 flex h-full ${heightClass} flex-col justify-end p-6 sm:p-8 md:p-10 ${
            hasImage ? 'text-white' : 'text-fg'
          }`}
        >
          <div className="max-w-2xl">
            {banner.eyebrow ? (
              <p
                className={`font-mono text-[11px] font-medium uppercase tracking-[0.14em] ${
                  hasImage ? 'text-white/75' : 'text-fg-muted'
                }`}
              >
                {banner.eyebrow}
              </p>
            ) : null}
            {banner.title ? (
              <h2
                className={`mt-2 font-serif text-2xl font-medium leading-[1.12] tracking-[-0.02em] sm:text-3xl md:text-4xl ${
                  hasImage ? 'text-white' : 'text-fg'
                }`}
              >
                {banner.title}
              </h2>
            ) : null}
            {banner.subtitle ? (
              <p
                className={`mt-2.5 max-w-[58ch] text-sm leading-relaxed sm:text-base ${
                  hasImage ? 'text-white/85' : 'text-fg-secondary'
                }`}
              >
                {banner.subtitle}
              </p>
            ) : null}
            {linkUrl && banner.cta_label ? (
              <span
                className={`mt-5 inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-medium transition-colors ${
                  hasImage
                    ? 'border border-white/30 bg-white/15 text-white backdrop-blur-md group-hover:bg-white/25'
                    : 'border border-border bg-surface text-fg group-hover:bg-inverse-bg group-hover:text-inverse-fg'
                }`}
              >
                <span>{banner.cta_label}</span>
                <ArrowUpRight className="h-3.5 w-3.5" strokeWidth={1.7} aria-hidden="true" />
              </span>
            ) : null}
          </div>
        </div>
      ) : null}
    </div>
  );

  const wrapperClass =
    variant === 'section'
      ? `mx-auto max-w-[1200px] px-5 py-8 md:px-8 md:py-10 xl:px-12 ${className}`
      : `mb-10 ${className}`;

  return (
    <div className={wrapperClass}>
      {linkUrl ? (
        isExternal || openInNewTab ? (
          <a
            href={linkUrl}
            target={openInNewTab ? '_blank' : undefined}
            rel={openInNewTab ? 'noopener noreferrer' : undefined}
            className="block focus-visible:outline-2"
          >
            {inner}
          </a>
        ) : (
          <Link href={linkUrl} className="block focus-visible:outline-2">
            {inner}
          </Link>
        )
      ) : (
        inner
      )}
    </div>
  );
}
