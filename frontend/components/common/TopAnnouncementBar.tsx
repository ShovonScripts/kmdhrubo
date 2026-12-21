'use client';

import { ArrowUpRight, X } from 'lucide-react';
import Link from 'next/link';
import { useState } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { BannerSlotDto } from '@/lib/api/schemas';

type Props = {
  banner: BannerSlotDto | null | undefined;
};

export function TopAnnouncementBar({ banner }: Props) {
  const [dismissed, setDismissed] = useState(false);

  if (dismissed || !banner || !banner.enabled || (!banner.image && !banner.title && !banner.subtitle)) {
    return null;
  }

  const linkUrl = banner.link_url?.trim() || null;
  const isExternal = linkUrl ? /^https?:\/\//i.test(linkUrl) : false;
  const openInNewTab = Boolean(banner.open_in_new_tab);
  const label = banner.title || banner.subtitle || banner.eyebrow || 'Announcement';

  const content = (
    <div className="flex min-w-0 items-center justify-center gap-3 text-center text-xs">
      {banner.image ? (
        <div className="hidden h-7 w-14 shrink-0 overflow-hidden rounded border border-white/20 sm:block">
          <ResponsiveImage
            media={banner.image}
            alt={banner.alt_text || label}
            sizes="56px"
            className="h-full w-full object-cover"
          />
        </div>
      ) : null}
      <div className="flex min-w-0 flex-wrap items-center justify-center gap-x-2 gap-y-0.5">
        {banner.eyebrow ? (
          <span className="rounded-full border border-white/25 px-2 py-0.5 font-mono text-[10px] uppercase tracking-[0.12em] text-white/80">
            {banner.eyebrow}
          </span>
        ) : null}
        <span className="truncate font-medium text-white">{label}</span>
        {banner.cta_label ? (
          <span className="inline-flex items-center gap-0.5 underline underline-offset-4 text-white/90">
            <span>{banner.cta_label}</span>
            <ArrowUpRight className="h-3 w-3" strokeWidth={1.75} aria-hidden="true" />
          </span>
        ) : null}
      </div>
    </div>
  );

  return (
    <div className="relative z-40 border-b border-white/10 bg-neutral-950 text-white">
      <div className="mx-auto flex max-w-[1440px] items-center justify-between gap-3 px-4 py-2 md:px-8">
        <div className="w-6 shrink-0" aria-hidden="true" />
        <div className="min-w-0 flex-1">
          {linkUrl ? (
            isExternal || openInNewTab ? (
              <a
                href={linkUrl}
                target={openInNewTab ? '_blank' : undefined}
                rel={openInNewTab ? 'noopener noreferrer' : undefined}
                className="block hover:opacity-90"
              >
                {content}
              </a>
            ) : (
              <Link href={linkUrl} className="block hover:opacity-90">
                {content}
              </Link>
            )
          ) : (
            content
          )}
        </div>
        <button
          type="button"
          onClick={() => setDismissed(true)}
          aria-label="Dismiss announcement bar"
          className="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-white/70 transition-colors hover:bg-white/10 hover:text-white"
        >
          <X className="h-3.5 w-3.5" strokeWidth={1.75} />
        </button>
      </div>
    </div>
  );
}
