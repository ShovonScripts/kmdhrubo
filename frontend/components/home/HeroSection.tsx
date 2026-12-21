'use client';

import { ArrowRight, ArrowUpRight, MapPin, Sparkles } from 'lucide-react';
import Link from 'next/link';
import { useCallback, useEffect, useRef, useState } from 'react';
import { CoverSlider } from '@/components/home/CoverSlider';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { HeroSlideDto, HomeStatsDto, MediaDto, PostSummaryDto } from '@/lib/api/schemas';

export const HERO_PRESETS = [
  'editorial-glass',
  'bento-dossier',
  'split-portrait',
  'kinetic-spotlight',
  'minimal-archive',
  'cover-slider',
] as const;

export type HeroPresetId = (typeof HERO_PRESETS)[number];

function isValidPreset(value: unknown): value is HeroPresetId {
  return typeof value === 'string' && (HERO_PRESETS as readonly string[]).includes(value);
}

const roleRouteMap: Record<string, string> = {
  journalist: '/blog',
  researcher: '/research',
  author: '/publications',
  'talk show host': '/talk-shows',
  photographer: '/photography',
};

function getRoleHref(role: string): string {
  return roleRouteMap[role.trim().toLowerCase()] ?? '/about';
}

type Props = {
  headline: string;
  intro: string;
  designations: string[];
  defaultPreset?: string;
  portrait?: MediaDto | null;
  heroImageMode?: 'auto' | 'frame' | 'background' | 'hidden';
  heroImageOverlay?: 'light' | 'balanced' | 'strong';
  heroImageAlt?: string | null;
  heroImageCaption?: string | null;
  slides?: HeroSlideDto[];
  sliderSettings?: {
    autoplay?: boolean;
    interval?: number;
    aspect?: 'cinema' | 'wide' | 'tall';
    transition?: 'fade' | 'slide' | 'zoom';
  };
  location?: string | null;
  latestPost?: PostSummaryDto | null;
  stats?: HomeStatsDto;
  primaryCta?: { label: string; url: string };
  secondaryCta?: { label: string; url: string };
};

const heroOverlayScrims = {
  light: 'bg-gradient-to-b from-bg/55 via-bg/65 to-bg/85',
  balanced: 'bg-gradient-to-b from-bg/72 via-bg/78 to-bg/92',
  strong: 'bg-gradient-to-b from-bg/85 via-bg/88 to-bg/96',
} as const;

export function HeroSection({
  headline,
  intro,
  designations,
  defaultPreset = 'editorial-glass',
  portrait = null,
  heroImageMode = 'auto',
  heroImageOverlay = 'balanced',
  heroImageAlt = null,
  heroImageCaption = null,
  slides = [],
  sliderSettings,
  location = 'Dhaka, Bangladesh',
  latestPost = null,
  stats,
  primaryCta = { label: 'Read articles', url: '/blog' },
  secondaryCta = { label: 'Get in touch', url: '/contact' },
}: Props) {
  const activePreset: HeroPresetId = isValidPreset(defaultPreset)
    ? defaultPreset
    : 'editorial-glass';

  const hasHeroImage = Boolean(portrait) && heroImageMode !== 'hidden';
  const showBackgroundBanner = hasHeroImage && heroImageMode === 'background';
  const showFramedPortrait =
    hasHeroImage &&
    (heroImageMode === 'frame' || (heroImageMode === 'auto' && activePreset === 'split-portrait'));
  const locations = (location || 'Dhaka, Bangladesh')
    .split('|')
    .map((item) => item.trim())
    .filter(Boolean);
  const locationList = locations.length > 0 ? locations : ['Dhaka, Bangladesh'];

  const [locationIndex, setLocationIndex] = useState(0);
  useEffect(() => {
    if (locationList.length <= 1) return;
    const id = window.setInterval(() => {
      setLocationIndex((i) => (i + 1) % locationList.length);
    }, 5000);
    return () => window.clearInterval(id);
  }, [locationList.length]);

  const activeLocation = locationList[locationIndex % locationList.length];

  const resolvedAlt = heroImageAlt?.trim() || portrait?.alt || headline;
  const resolvedCaption = heroImageCaption?.trim() || activeLocation;
  const scrimClass = heroOverlayScrims[heroImageOverlay] ?? heroOverlayScrims.balanced;

  const roles = designations.length > 0
    ? designations
    : ['Journalist', 'Researcher', 'Author', 'Talk Show Host', 'Photographer'];

  const [roleIndex, setRoleIndex] = useState(0);
  useEffect(() => {
    if (roles.length <= 1) return;
    const id = window.setInterval(() => {
      setRoleIndex((i) => (i + 1) % roles.length);
    }, 2800);
    return () => window.clearInterval(id);
  }, [roles.length]);

  const stageRef = useRef<HTMLElement | null>(null);
  const tiltRef = useRef<HTMLDivElement | null>(null);

  const handlePointerMove = useCallback((e: React.PointerEvent<HTMLElement>) => {
    const el = stageRef.current;
    if (!el) return;
    const rect = el.getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    el.style.setProperty('--spot-x', `${x.toFixed(1)}%`);
    el.style.setProperty('--spot-y', `${y.toFixed(1)}%`);

    const tiltEl = tiltRef.current;
    if (tiltEl) {
      const tRect = tiltEl.getBoundingClientRect();
      const nx = (e.clientX - (tRect.left + tRect.width / 2)) / (tRect.width / 2);
      const ny = (e.clientY - (tRect.top + tRect.height / 2)) / (tRect.height / 2);
      const rx = Math.max(-6, Math.min(6, -ny * 4.5));
      const ry = Math.max(-6, Math.min(6, nx * 4.5));
      tiltEl.style.transform = `perspective(900px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
    }
  }, []);

  const handlePointerLeave = useCallback(() => {
    if (tiltRef.current) {
      tiltRef.current.style.transform = 'perspective(900px) rotateX(0deg) rotateY(0deg)';
    }
  }, []);

  const statItems = [
    { label: 'Articles', value: stats?.posts ?? 0, href: '/blog' },
    { label: 'Research', value: stats?.research ?? 0, href: '/research' },
    { label: 'Talk Shows', value: stats?.talk_shows ?? 0, href: '/talk-shows' },
    { label: 'Photos', value: stats?.photos ?? 0, href: '/photography' },
  ];

  const activeRole = roles[roleIndex % roles.length];

  if (activePreset === 'cover-slider' && slides.length > 0) {
    return (
      <CoverSlider
        slides={slides}
        autoplay={sliderSettings?.autoplay ?? true}
        interval={sliderSettings?.interval ?? 6000}
        aspect={sliderSettings?.aspect ?? 'wide'}
        transition={sliderSettings?.transition ?? 'fade'}
      />
    );
  }

  return (
    <section
      ref={stageRef}
      onPointerMove={handlePointerMove}
      onPointerLeave={handlePointerLeave}
      className="relative overflow-hidden border-b border-border/70"
    >
      {showBackgroundBanner && portrait ? (
        <>
          <ResponsiveImage
            media={portrait}
            alt={resolvedAlt}
            priority
            sizes="100vw"
            className="pointer-events-none absolute inset-0 h-full w-full object-cover"
          />
          <div className={`pointer-events-none absolute inset-0 ${scrimClass}`} aria-hidden="true" />
        </>
      ) : null}
      <div className="kmd-hero-grid pointer-events-none absolute inset-0 opacity-75" aria-hidden="true" />
      <div className="kmd-spotlight pointer-events-none absolute inset-0" aria-hidden="true" />

      <div className="relative mx-auto max-w-[1200px] px-5 pt-12 pb-16 md:px-8 md:pt-16 md:pb-24 xl:px-12">
        <div className="mb-6 inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.14em] text-fg-muted">
          <span className="inline-block h-1.5 w-1.5 rounded-full bg-fg" aria-hidden="true" />
          <span key={activeLocation} className="inline-block kmd-enter">
            {activeLocation}
          </span>
          <span aria-hidden="true">·</span>
          <span key={activeRole} className="inline-block text-fg kmd-enter">
            {activeRole}
          </span>
        </div>

        {/* PRESET 01: EDITORIAL GLASS */}
        {activePreset === 'editorial-glass' ? (
          <div className="kmd-preset-swap grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div className="kmd-glass flex min-w-0 flex-col justify-between rounded-2xl p-7 sm:p-8 md:p-11 lg:col-span-7">
              <div>
                <h1 className="font-serif text-4xl font-medium leading-[1.02] tracking-[-0.028em] text-fg sm:text-5xl md:text-6xl lg:text-[4.25rem]">
                  {headline}
                </h1>
                {intro ? (
                  <p className="mt-5 max-w-[46ch] font-serif text-xl leading-[1.52] text-fg-secondary md:text-2xl">
                    {intro}
                  </p>
                ) : null}

                <div className="mt-6 flex flex-wrap gap-2">
                  {roles.map((role) => (
                    <Link
                      key={role}
                      href={getRoleHref(role)}
                      className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                    >
                      {role}
                    </Link>
                  ))}
                </div>
              </div>

              <div className="mt-9 flex flex-wrap gap-3">
                <Link
                  href={primaryCta.url}
                  className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                >
                  <span>{primaryCta.label}</span>
                  <ArrowRight
                    className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                    strokeWidth={1.6}
                    aria-hidden="true"
                  />
                </Link>
                <Link
                  href={secondaryCta.url}
                  className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
                >
                  {secondaryCta.label}
                </Link>
              </div>
            </div>

            <div className="flex min-w-0 flex-col gap-5 lg:col-span-5">
              {latestPost ? (
                <Link
                  href={`/blog/${latestPost.slug}`}
                  className="kmd-glass kmd-card-hover group flex flex-1 flex-col justify-between rounded-2xl p-6"
                >
                  <div>
                    <div className="flex items-center justify-between gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted">
                      <span>Latest Dispatch</span>
                      <span className="tabular-nums">{latestPost.reading_time_minutes} min read</span>
                    </div>
                    {latestPost.featured_media ? (
                      <div className="mt-4 overflow-hidden rounded-xl border border-[var(--glass-border)]">
                        <ResponsiveImage
                          media={latestPost.featured_media}
                          alt={latestPost.featured_media.alt ?? latestPost.title}
                          sizes="(max-width: 1024px) 100vw, 440px"
                          className="aspect-16/9 w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
                        />
                      </div>
                    ) : null}
                    <h2 className="mt-4 font-serif text-xl font-medium leading-snug text-fg group-hover:underline group-hover:decoration-1 group-hover:underline-offset-4">
                      {latestPost.title}
                    </h2>
                    {latestPost.excerpt ? (
                      <p className="mt-2 line-clamp-2 text-xs leading-relaxed text-fg-secondary">
                        {latestPost.excerpt}
                      </p>
                    ) : null}
                  </div>
                  <div className="mt-4 flex items-center justify-between border-t border-[var(--glass-border)] pt-3 text-xs font-medium text-fg">
                    <span>Read feature</span>
                    <ArrowUpRight
                      className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                      strokeWidth={1.6}
                      aria-hidden="true"
                    />
                  </div>
                </Link>
              ) : null}

              <div className="grid grid-cols-2 gap-3.5">
                {(latestPost ? statItems.slice(0, 2) : statItems).map((item) => (
                  <Link
                    key={item.label}
                    href={item.href}
                    className="kmd-glass kmd-card-hover group flex flex-col justify-between rounded-2xl p-4 sm:p-5"
                  >
                    <div className="flex items-center justify-between text-fg-muted">
                      <span className="font-mono text-[11px] uppercase tracking-wider">
                        {item.label}
                      </span>
                      <ArrowUpRight
                        className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                        strokeWidth={1.5}
                        aria-hidden="true"
                      />
                    </div>
                    <p className="mt-2 font-serif text-3xl font-medium tabular-nums text-fg">
                      {item.value}
                    </p>
                  </Link>
                ))}
              </div>
            </div>
          </div>
        ) : null}

        {/* PRESET 02: BENTO DOSSIER */}
        {activePreset === 'bento-dossier' ? (
          <div className="kmd-preset-swap grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div className="kmd-glass flex flex-col justify-between rounded-2xl p-8 md:p-11 lg:col-span-7">
              <div>
                <span className="kmd-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-medium text-fg-secondary">
                  <Sparkles className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
                  <span>Editorial & Research Dossier</span>
                </span>
                <h1 className="mt-5 font-serif text-5xl font-medium leading-[1.01] tracking-[-0.028em] text-fg md:text-7xl">
                  {headline}
                </h1>
                {intro ? (
                  <p className="mt-5 max-w-[46ch] font-serif text-xl leading-[1.52] text-fg-secondary">
                    {intro}
                  </p>
                ) : null}
              </div>

              <div className="mt-8 flex flex-wrap items-center gap-3">
                <Link
                  href={primaryCta.url}
                  className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                >
                  <span>{primaryCta.label}</span>
                  <ArrowRight
                    className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                    strokeWidth={1.6}
                    aria-hidden="true"
                  />
                </Link>
                <Link
                  href={secondaryCta.url}
                  className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
                >
                  {secondaryCta.label}
                </Link>
              </div>
            </div>

            <div className="grid grid-cols-2 gap-4 lg:col-span-5">
              {statItems.map((item) => (
                <Link
                  key={item.label}
                  href={item.href}
                  className="kmd-glass kmd-card-hover group flex flex-col justify-between rounded-2xl p-5"
                >
                  <div className="flex items-center justify-between text-fg-muted">
                    <span className="text-[11px] font-medium uppercase tracking-wider">
                      {item.label}
                    </span>
                    <ArrowUpRight
                      className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                      strokeWidth={1.6}
                      aria-hidden="true"
                    />
                  </div>
                  <p className="mt-5 font-serif text-4xl font-medium tabular-nums text-fg">
                    {item.value}
                  </p>
                </Link>
              ))}

              <div className="kmd-glass col-span-2 rounded-2xl p-5">
                <p className="text-[11px] font-medium uppercase tracking-wider text-fg-muted">
                  Disciplines
                </p>
                <div className="mt-3 flex flex-wrap gap-2">
                  {roles.map((role) => (
                    <Link
                      key={role}
                      href={getRoleHref(role)}
                      className="kmd-glass-pill rounded-full px-3 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                    >
                      {role}
                    </Link>
                  ))}
                </div>
              </div>
            </div>
          </div>
        ) : null}

        {/* PRESET 03: SPLIT PORTRAIT (3D TILT FRAME) */}
        {activePreset === 'split-portrait' ? (
          <div className="kmd-preset-swap grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
            <div className="lg:col-span-7">
              <div className="inline-flex items-center gap-2 text-xs text-fg-muted">
                <MapPin className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
                <span key={activeLocation} className="inline-block kmd-enter">
                  {activeLocation}
                </span>
              </div>
              <h1 className="mt-4 font-serif text-5xl font-medium leading-[1.01] tracking-[-0.028em] text-fg md:text-7xl">
                {headline}
              </h1>
              {intro ? (
                <p className="mt-6 max-w-[46ch] font-serif text-xl leading-[1.55] text-fg-secondary md:text-2xl">
                  {intro}
                </p>
              ) : null}

              <div className="mt-6 flex flex-wrap gap-2">
                {roles.map((role) => (
                  <Link
                    key={role}
                    href={getRoleHref(role)}
                    className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                  >
                    {role}
                  </Link>
                ))}
              </div>

              <div className="mt-9 flex flex-wrap gap-3">
                <Link
                  href={primaryCta.url}
                  className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                >
                  <span>{primaryCta.label}</span>
                  <ArrowRight
                    className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                    strokeWidth={1.6}
                    aria-hidden="true"
                  />
                </Link>
                <Link
                  href={secondaryCta.url}
                  className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
                >
                  {secondaryCta.label}
                </Link>
              </div>
            </div>

            <div className="lg:col-span-5">
              <div
                ref={tiltRef}
                className="kmd-glass group rounded-2xl p-4 transition-transform duration-200 ease-out will-change-transform"
              >
                {portrait && showFramedPortrait ? (
                  <div>
                    <div className="overflow-hidden rounded-xl border border-[var(--glass-border)]">
                      <ResponsiveImage
                        media={portrait}
                        alt={resolvedAlt}
                        priority
                        className="aspect-4/5 w-full object-cover grayscale transition-all duration-500 ease-[var(--ease-out)] group-hover:scale-[1.02] group-hover:grayscale-0"
                      />
                    </div>
                    <div className="mt-3 flex items-center justify-between px-1 text-xs text-fg-secondary">
                      <span className="font-mono text-[11px] uppercase tracking-wider text-fg-muted">
                        {resolvedCaption}
                      </span>
                      <Link href="/about" className="underline underline-offset-4 hover:text-fg">
                        Profile →
                      </Link>
                    </div>
                  </div>
                ) : (
                  <div className="flex aspect-4/5 flex-col justify-between rounded-xl border border-[var(--glass-border)] bg-surface/60 p-7">
                    <div className="flex items-center justify-between font-mono text-[11px] uppercase tracking-widest text-fg-muted">
                      <span>MONO // 35MM</span>
                      <span>{stats?.posts ?? 0} DISPATCHES</span>
                    </div>
                    <div className="my-auto text-center">
                      <p className="font-serif text-6xl font-medium tracking-tight text-fg md:text-7xl">
                        KMD
                      </p>
                      <p className="mt-3 text-xs uppercase tracking-[0.22em] text-fg-muted">
                        Journalism · Research · Frame
                      </p>
                    </div>
                    <div className="flex items-center justify-between border-t border-[var(--glass-border)] pt-3 text-xs text-fg-secondary">
                      <span key={activeLocation} className="inline-block kmd-enter">
                        {activeLocation}
                      </span>
                      <Link href="/about" className="underline underline-offset-4 hover:text-fg">
                        Profile →
                      </Link>
                    </div>
                  </div>
                )}
              </div>
            </div>
          </div>
        ) : null}

        {/* PRESET 04: KINETIC SPOTLIGHT (CENTERED STAGE) */}
        {activePreset === 'kinetic-spotlight' ? (
          <div className="kmd-preset-swap">
            <div className="kmd-glass mx-auto max-w-4xl rounded-3xl px-6 py-12 text-center md:px-12 md:py-16">
              <div className="kmd-glass-pill mx-auto inline-flex items-center gap-2 rounded-full px-4 py-1 text-xs font-medium text-fg-secondary">
                <span className="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-fg" aria-hidden="true" />
                <span>{activeRole}</span>
              </div>

              <h1 className="mt-6 font-serif text-5xl font-medium leading-[0.98] tracking-[-0.03em] text-fg md:text-7xl lg:text-8xl">
                {headline}
              </h1>

              {intro ? (
                <p className="mx-auto mt-6 max-w-[50ch] font-serif text-lg leading-[1.55] text-fg-secondary md:text-2xl">
                  {intro}
                </p>
              ) : null}

              <div className="mt-7 flex flex-wrap justify-center gap-2">
                {roles.map((role) => (
                  <Link
                    key={role}
                    href={getRoleHref(role)}
                    className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                  >
                    {role}
                  </Link>
                ))}
              </div>

              <div className="mt-9 flex flex-wrap justify-center gap-3">
                <Link
                  href={primaryCta.url}
                  className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-7 text-sm font-medium"
                >
                  <span>{primaryCta.label}</span>
                  <ArrowRight
                    className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                    strokeWidth={1.6}
                    aria-hidden="true"
                  />
                </Link>
                <Link
                  href={secondaryCta.url}
                  className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-7 text-sm font-medium"
                >
                  {secondaryCta.label}
                </Link>
              </div>

              <div className="mt-10 grid grid-cols-2 gap-3 border-t border-[var(--glass-border)] pt-6 text-left sm:grid-cols-4">
                {statItems.map((item) => (
                  <Link
                    key={item.label}
                    href={item.href}
                    className="rounded-xl px-3 py-2 transition-colors hover:bg-surface/60"
                  >
                    <p className="font-serif text-2xl font-medium tabular-nums text-fg">
                      {item.value}
                    </p>
                    <p className="text-[11px] uppercase tracking-wider text-fg-muted">
                      {item.label}
                    </p>
                  </Link>
                ))}
              </div>
            </div>
          </div>
        ) : null}

        {/* PRESET 05: MINIMAL ARCHIVE (SWISS LEDGER) */}
        {activePreset === 'minimal-archive' ? (
          <div className="kmd-preset-swap">
            <div className="kmd-glass rounded-2xl p-8 md:p-12">
              <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--glass-border)] pb-4 font-mono text-[11px] uppercase tracking-[0.16em] text-fg-muted">
                <span>ARCHIVE // {headline}</span>
                <span key={activeLocation} className="inline-block kmd-enter">
                  {activeLocation}
                </span>
              </div>

              <div className="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-end">
                <div className="lg:col-span-7">
                  <h1 className="font-serif text-5xl font-medium leading-[1.02] tracking-[-0.028em] text-fg md:text-7xl">
                    {headline}
                  </h1>
                  {intro ? (
                    <p className="mt-6 max-w-[48ch] font-serif text-xl leading-[1.55] text-fg-secondary">
                      {intro}
                    </p>
                  ) : null}
                  <div className="mt-6 flex flex-wrap gap-2">
                    {roles.map((role) => (
                      <Link
                        key={role}
                        href={getRoleHref(role)}
                        className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                      >
                        {role}
                      </Link>
                    ))}
                  </div>
                  <div className="mt-8 flex flex-wrap gap-3">
                    <Link
                      href={primaryCta.url}
                      className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                    >
                      <span>{primaryCta.label}</span>
                      <ArrowRight
                        className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1"
                        strokeWidth={1.6}
                        aria-hidden="true"
                      />
                    </Link>
                    <Link
                      href={secondaryCta.url}
                      className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
                    >
                      {secondaryCta.label}
                    </Link>
                  </div>
                </div>

                <div className="lg:col-span-5">
                  <ul className="divide-y divide-[var(--glass-border)] border-t border-b border-[var(--glass-border)]">
                    {statItems.map((item, idx) => (
                      <li key={item.label}>
                        <Link
                          href={item.href}
                          className="group flex items-center justify-between py-3.5 text-sm transition-colors hover:text-fg"
                        >
                          <span className="flex items-center gap-3">
                            <span className="font-mono text-xs text-fg-muted">
                              0{idx + 1}
                            </span>
                            <span className="font-medium text-fg">{item.label}</span>
                          </span>
                          <span className="flex items-center gap-2 font-mono text-xs tabular-nums text-fg-secondary">
                            <span>{item.value}</span>
                            <ArrowRight
                              className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-1"
                              strokeWidth={1.6}
                              aria-hidden="true"
                            />
                          </span>
                        </Link>
                      </li>
                    ))}
                  </ul>
                </div>
              </div>
            </div>
          </div>
        ) : null}
      </div>
    </section>
  );
}
