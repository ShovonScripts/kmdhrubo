'use client';

import { Menu, Search, Volume2, VolumeX, X } from 'lucide-react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useEffect, useState, useSyncExternalStore } from 'react';
import { useSound } from '@/components/audio/SoundProvider';
import { ThemeToggle } from '@/components/theme/ThemeToggle';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  siteName: string;
  items: SiteDto['menus']['header'];
};

const emptySubscribe = () => () => {};

export function SiteHeader({ siteName, items }: Props) {
  const pathname = usePathname();
  const [mobileOpen, setMobileOpen] = useState(false);
  const { enabled: soundEnabled, toggle: toggleSound } = useSound();
  const mounted = useSyncExternalStore(emptySubscribe, () => true, () => false);

  useEffect(() => {
    if (!mobileOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setMobileOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [mobileOpen]);

  return (
    <header className="sticky top-0 z-40 border-b border-border bg-bg/85 backdrop-blur-md">
      <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-6 px-5 py-4 md:px-8 xl:px-12">
        <Link
          href="/"
          className="font-serif text-xl font-medium tracking-[-0.015em] text-fg transition-opacity duration-150 hover:opacity-75"
        >
          {siteName}
        </Link>

        <nav aria-label="Primary" className="hidden items-center gap-7 md:flex">
          {items.map((item) => {
            const isActive =
              !item.external &&
              (pathname === item.url ||
                (item.url !== '/' && pathname.startsWith(`${item.url}/`)));

            return item.external ? (
              <a
                key={`${item.label}-${item.url}`}
                href={item.url}
                target="_blank"
                rel="noopener noreferrer"
                className="text-[13.5px] font-normal text-fg-secondary transition-colors duration-150 hover:text-fg"
              >
                {item.label}
              </a>
            ) : (
              <Link
                key={`${item.label}-${item.url}`}
                href={item.url}
                aria-current={isActive ? 'page' : undefined}
                className={`relative py-1 text-[13.5px] transition-colors duration-150 ${
                  isActive
                    ? 'font-medium text-fg after:absolute after:right-0 after:bottom-0 after:left-0 after:h-[2px] after:bg-accent'
                    : 'text-fg-secondary hover:text-fg'
                }`}
              >
                {item.label}
              </Link>
            );
          })}
        </nav>

        <div className="flex items-center gap-2">
          <Link
            href="/search"
            aria-label="Search archive"
            className="inline-flex h-9 w-9 items-center justify-center rounded-[4px] border border-transparent text-fg-secondary transition-colors duration-150 hover:border-border hover:bg-surface hover:text-fg active:scale-[0.97]"
          >
            <Search className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
          </Link>

          <button
            type="button"
            onClick={toggleSound}
            aria-label={mounted && !soundEnabled ? 'Enable click sound' : 'Mute click sound'}
            aria-pressed={mounted ? soundEnabled : true}
            className="inline-flex h-9 w-9 items-center justify-center rounded-[4px] border border-transparent text-fg-secondary transition-colors duration-150 hover:border-border hover:bg-surface hover:text-fg active:scale-[0.97]"
          >
            {mounted && !soundEnabled ? (
              <VolumeX className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
            ) : (
              <Volume2 className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
            )}
          </button>

          <ThemeToggle />

          <button
            type="button"
            onClick={() => setMobileOpen((v) => !v)}
            aria-expanded={mobileOpen}
            aria-label={mobileOpen ? 'Close menu' : 'Open menu'}
            className="inline-flex h-9 w-9 items-center justify-center rounded-[4px] border border-border bg-surface text-fg md:hidden"
          >
            {mobileOpen ? (
              <X className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
            ) : (
              <Menu className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
            )}
          </button>
        </div>
      </div>

      {mobileOpen ? (
        <nav
          aria-label="Mobile"
          className="kmd-enter border-t border-border bg-bg px-5 py-4 md:hidden"
        >
          <ul className="space-y-1">
            {items.map((item) => {
              const isActive =
                !item.external &&
                (pathname === item.url ||
                  (item.url !== '/' && pathname.startsWith(`${item.url}/`)));
              return (
                <li key={`${item.label}-${item.url}`}>
                  <Link
                    href={item.url}
                    onClick={() => setMobileOpen(false)}
                    className={`block rounded-[4px] px-3 py-2.5 text-sm transition-colors ${
                      isActive
                        ? 'bg-surface font-medium text-fg'
                        : 'text-fg-secondary hover:bg-surface hover:text-fg'
                    }`}
                  >
                    {item.label}
                  </Link>
                </li>
              );
            })}
          </ul>
        </nav>
      ) : null}
    </header>
  );
}
