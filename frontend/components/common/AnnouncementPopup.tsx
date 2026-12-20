'use client';

import Link from 'next/link';
import { X } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  announcement: SiteDto['announcement'];
};

export function AnnouncementPopup({ announcement }: Props) {
  const [open, setOpen] = useState(false);

  const isEnabled = Boolean(announcement?.enabled && announcement?.image);
  const storageKey = `kmd_announcement_dismissed_${announcement?.version ?? '1'}`;

  useEffect(() => {
    if (!isEnabled) return;
    try {
      if (sessionStorage.getItem(storageKey) === '1') return;
    } catch {
      // ignore storage access issues
    }

    const timer = window.setTimeout(() => setOpen(true), 350);
    return () => window.clearTimeout(timer);
  }, [isEnabled, storageKey]);

  const dismiss = useCallback(() => {
    setOpen(false);
    try {
      sessionStorage.setItem(storageKey, '1');
    } catch {
      // ignore storage access issues
    }
  }, [storageKey]);

  useEffect(() => {
    if (!open) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') dismiss();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [open, dismiss]);

  if (!open || !announcement?.enabled || !announcement.image) {
    return null;
  }

  const alt = announcement.alt_text || announcement.image.alt || 'Announcement';
  const linkUrl = announcement.link_url?.trim() || null;
  const openInNewTab = announcement.open_in_new_tab ?? true;
  const isExternal = linkUrl ? /^https?:\/\//i.test(linkUrl) : false;

  const imageNode = (
    <ResponsiveImage
      media={announcement.image}
      alt={alt}
      sizes="(max-width: 768px) 92vw, 680px"
      priority
      className="max-h-[78vh] w-full object-contain transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.015]"
    />
  );

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-label={alt}
      className="kmd-modal-enter fixed inset-0 z-50 flex items-center justify-center bg-overlay p-4 backdrop-blur-md sm:p-6"
      onClick={dismiss}
    >
      <div
        className="kmd-glass relative w-full max-w-[680px] overflow-hidden rounded-2xl border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <button
          type="button"
          onClick={dismiss}
          aria-label="Close announcement"
          className="absolute top-3 right-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/25 bg-black/55 text-white backdrop-blur-md transition-[background-color,transform] duration-200 hover:scale-105 hover:bg-black/80 active:scale-95"
        >
          <X className="h-4 w-4" strokeWidth={1.75} />
        </button>

        {linkUrl ? (
          isExternal || openInNewTab ? (
            <a
              href={linkUrl}
              target={openInNewTab ? '_blank' : undefined}
              rel={openInNewTab ? 'noopener noreferrer' : undefined}
              onClick={dismiss}
              className="group block overflow-hidden focus-visible:outline-2"
            >
              {imageNode}
            </a>
          ) : (
            <Link
              href={linkUrl}
              onClick={dismiss}
              className="group block overflow-hidden focus-visible:outline-2"
            >
              {imageNode}
            </Link>
          )
        ) : (
          <div className="overflow-hidden">{imageNode}</div>
        )}
      </div>
    </div>
  );
}
