'use client';

import { Menu, Search, Volume2, VolumeX, X } from 'lucide-react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useCallback, useEffect, useRef, useState, useSyncExternalStore } from 'react';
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
  const [scrolled, setScrolled] = useState(false);
  const [hoveredKey, setHoveredKey] = useState<string | null>(null);
  const [indicator, setIndicator] = useState<{ left: number; width: number; visible: boolean }>({
    left: 0,
    width: 0,
    visible: false,
  });

  const navRef = useRef<HTMLElement | null>(null);
  const linkRefs = useRef<Record<string, HTMLElement | null>>({});

  const { enabled: soundEnabled, toggle: toggleSound } = useSound();
  const mounted = useSyncExternalStore(emptySubscribe, () => true, () => false);

  const isItemActive = useCallback(
    (item: SiteDto['menus']['header'][number]) =>
      !item.external &&
      (pathname === item.url || (item.url !== '/' && pathname.startsWith(`${item.url}/`))),
    [pathname],
  );

  const activeKey = (() => {
    const active = items.find((item) => isItemActive(item));
    return active ? `${active.label}-${active.url}` : null;
  })();

  const targetKey = hoveredKey ?? activeKey;

  const syncIndicator = useCallback(() => {
    const navEl = navRef.current;
    if (!navEl || !targetKey) {
      setIndicator((prev) => (prev.visible ? { ...prev, visible: false } : prev));
      return;
    }

    const linkEl = linkRefs.current[targetKey];
    if (!linkEl) {
      setIndicator((prev) => (prev.visible ? { ...prev, visible: false } : prev));
      return;
    }

    setIndicator({
      left: linkEl.offsetLeft,
      width: linkEl.offsetWidth,
      visible: true,
    });
  }, [targetKey]);

  useEffect(() => {
    syncIndicator();
    window.addEventListener('resize', syncIndicator);
    return () => window.removeEventListener('resize', syncIndicator);
  }, [syncIndicator]);

  useEffect(() => {
    const onScroll = () => {
      setScrolled(window.scrollY > 12);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    if (!mobileOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setMobileOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [mobileOpen]);

  return (
    <header
      className={`sticky top-0 z-40 border-b transition-[background-color,border-color,box-shadow,backdrop-filter] duration-300 ease-[var(--ease-out)] ${
        scrolled
          ? 'border-[var(--glass-border)] bg-[var(--glass-bg-strong)] shadow-[var(--glass-shadow)] backdrop-blur-xl saturate-150'
          : 'border-border/70 bg-bg/70 backdrop-blur-md'
      }`}
    >
      <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-4 px-5 py-3.5 md:px-8 xl:px-12">
        <Link
          href="/"
          className="font-serif text-xl font-medium tracking-[-0.015em] text-fg transition-[opacity,transform] duration-200 hover:opacity-75 active:scale-[0.98]"
        >
          {siteName}
        </Link>

        <nav
          ref={navRef}
          aria-label="Primary"
          onMouseLeave={() => setHoveredKey(null)}
          className="relative hidden items-center gap-1 rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg)] p-1 shadow-[inset_0_1px_0_0_var(--glass-highlight)] backdrop-blur-md lg:flex"
        >
          <span
            aria-hidden="true"
            className="pointer-events-none absolute top-1 bottom-1 left-0 rounded-full bg-inverse-bg shadow-sm transition-[transform,width,opacity] duration-300 ease-[var(--ease-out)]"
            style={{
              width: `${indicator.width}px`,
              transform: `translateX(${indicator.left}px)`,
              opacity: indicator.visible ? 1 : 0,
            }}
          />

          {items.map((item) => {
            const key = `${item.label}-${item.url}`;
            const isActive = isItemActive(item);
            const isHighlighted = targetKey === key;

            return item.external ? (
              <a
                key={key}
                ref={(el) => {
                  linkRefs.current[key] = el;
                }}
                href={item.url}
                target="_blank"
                rel="noopener noreferrer"
                onMouseEnter={() => setHoveredKey(key)}
                onFocus={() => setHoveredKey(key)}
                onBlur={() => setHoveredKey(null)}
                className={`relative z-10 rounded-full px-3.5 py-1.5 text-[13px] font-medium transition-colors duration-200 ${
                  isHighlighted ? 'text-inverse-fg' : 'text-fg-secondary hover:text-fg'
                }`}
              >
                {item.label}
              </a>
            ) : (
              <Link
                key={key}
                ref={(el) => {
                  linkRefs.current[key] = el;
                }}
                href={item.url}
                aria-current={isActive ? 'page' : undefined}
                onMouseEnter={() => setHoveredKey(key)}
                onFocus={() => setHoveredKey(key)}
                onBlur={() => setHoveredKey(null)}
                className={`relative z-10 rounded-full px-3.5 py-1.5 text-[13px] font-medium transition-colors duration-200 ${
                  isHighlighted ? 'text-inverse-fg' : 'text-fg-secondary hover:text-fg'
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
            className="kmd-btn-glass inline-flex h-9 w-9 items-center justify-center rounded-full text-fg-secondary hover:text-fg"
          >
            <Search className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
          </Link>

          <button
            type="button"
            onClick={toggleSound}
            aria-label={mounted && !soundEnabled ? 'Enable click sound' : 'Mute click sound'}
            aria-pressed={mounted ? soundEnabled : true}
            className="kmd-btn-glass inline-flex h-9 w-9 items-center justify-center rounded-full text-fg-secondary hover:text-fg"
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
            className="kmd-btn-glass inline-flex h-9 w-9 items-center justify-center rounded-full text-fg lg:hidden"
          >
            <span className="relative flex h-4 w-4 items-center justify-center">
              <Menu
                className={`absolute h-4 w-4 transition-all duration-200 ease-[var(--ease-out)] ${
                  mobileOpen ? 'scale-75 rotate-90 opacity-0' : 'scale-100 rotate-0 opacity-100'
                }`}
                strokeWidth={1.5}
                aria-hidden="true"
              />
              <X
                className={`absolute h-4 w-4 transition-all duration-200 ease-[var(--ease-out)] ${
                  mobileOpen ? 'scale-100 rotate-0 opacity-100' : 'scale-75 -rotate-90 opacity-0'
                }`}
                strokeWidth={1.5}
                aria-hidden="true"
              />
            </span>
          </button>
        </div>
      </div>

      <div
        aria-hidden={!mobileOpen}
        className={`grid transition-[grid-template-rows,opacity] duration-300 ease-[var(--ease-drawer)] lg:hidden ${
          mobileOpen ? 'grid-rows-[1fr] opacity-100' : 'pointer-events-none grid-rows-[0fr] opacity-0'
        }`}
      >
        <div className="overflow-hidden">
          <nav
            aria-label="Mobile"
            className="border-t border-[var(--glass-border)] bg-[var(--glass-bg-strong)] px-5 py-4 backdrop-blur-xl"
          >
            <ul className="space-y-1">
              {items.map((item, idx) => {
                const isActive = isItemActive(item);
                return (
                  <li
                    key={`${item.label}-${item.url}`}
                    style={{
                      transitionDelay: mobileOpen ? `${idx * 30}ms` : '0ms',
                    }}
                    className={`transition-[opacity,transform] duration-300 ease-[var(--ease-out)] ${
                      mobileOpen ? 'translate-x-0 opacity-100' : '-translate-x-2 opacity-0'
                    }`}
                  >
                    <Link
                      href={item.url}
                      tabIndex={mobileOpen ? undefined : -1}
                      onClick={() => setMobileOpen(false)}
                      className={`block rounded-lg px-3.5 py-2.5 text-sm transition-colors duration-150 ${
                        isActive
                          ? 'bg-inverse-bg font-medium text-inverse-fg'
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
        </div>
      </div>
    </header>
  );
}
