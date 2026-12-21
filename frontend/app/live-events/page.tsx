import { ArrowUpRight, Calendar, MapPin, Radio } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { BannerSlot } from '@/components/common/BannerSlot';
import {
  formatEventDate,
  LiveEventCard,
  LiveEventStateBadge,
} from '@/components/content/LiveEventCard';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { YoutubeFacade } from '@/components/media/YoutubeFacade';
import { getBanner } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';
import { LiveEventsResponseSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Live Events',
  description: 'Live broadcasts, upcoming talks, and recorded event replays by KM Dhrubo.',
};

export default async function LiveEventsPage() {
  const [data, banner] = await Promise.all([
    apiGet('/live-events', {
      schema: LiveEventsResponseSchema,
      tags: ['live-events'],
      revalidate: 60,
    }).catch(() => ({ live: [], upcoming: [], ended: [], all: [] })),
    getBanner('page_live_events'),
  ]);

  const [spotlight, ...otherLive] = data.live;
  const hasAny = data.all.length > 0;

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />

      <div className="kmd-stagger-1 inline-flex items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-fg-muted">
        <Radio className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
        <span>Live Broadcasts &amp; Events</span>
      </div>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em] text-fg md:text-5xl">
        Live Events
      </h1>
      <p className="kmd-stagger-2 mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Join upcoming live discussions, broadcasts, and public talks — or watch replays anytime.
      </p>

      {!hasAny ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-2xl p-8">
          <p className="font-serif text-lg text-fg">No live events scheduled yet</p>
          <p className="mt-1 text-sm text-fg-muted">
            Upcoming broadcasts and live talks will appear here once published.
          </p>
        </div>
      ) : null}

      {/* LIVE NOW SPOTLIGHT */}
      {spotlight ? (
        <div className="mt-12">
          <div className="kmd-glass overflow-hidden rounded-3xl border border-red-500/30 p-5 sm:p-7 md:p-8">
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
              <LiveEventStateBadge state="live" />
              {spotlight.starts_at ? (
                <span className="inline-flex items-center gap-1.5 font-mono text-xs text-fg-muted">
                  <Calendar className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
                  <span>{formatEventDate(spotlight.starts_at, spotlight.timezone)}</span>
                </span>
              ) : null}
            </div>

            <div className="grid grid-cols-1 gap-7 lg:grid-cols-12 lg:items-center">
              <div className="lg:col-span-7">
                {spotlight.youtube_id ? (
                  <div className="overflow-hidden rounded-2xl border border-[var(--glass-border)]">
                    <YoutubeFacade videoId={spotlight.youtube_id} title={spotlight.title} />
                  </div>
                ) : spotlight.cover ? (
                  <div className="overflow-hidden rounded-2xl border border-[var(--glass-border)]">
                    <ResponsiveImage
                      media={spotlight.cover}
                      alt={spotlight.title}
                      priority
                      className="aspect-video w-full object-cover"
                    />
                  </div>
                ) : null}
              </div>

              <div className="lg:col-span-5">
                <h2 className="font-serif text-3xl font-medium leading-tight text-fg md:text-4xl">
                  <Link href={`/live-events/${spotlight.slug}`} className="underline-offset-4 hover:underline">
                    {spotlight.title}
                  </Link>
                </h2>
                {spotlight.summary ? (
                  <p className="mt-4 text-sm leading-relaxed text-fg-secondary sm:text-base">
                    {spotlight.summary}
                  </p>
                ) : null}
                {(spotlight.platform || spotlight.location) ? (
                  <p className="mt-4 inline-flex items-center gap-1.5 text-xs text-fg-muted">
                    <MapPin className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
                    <span>{[spotlight.platform, spotlight.location].filter(Boolean).join(' · ')}</span>
                  </p>
                ) : null}
                <div className="mt-6 flex flex-wrap gap-3">
                  <Link
                    href={`/live-events/${spotlight.slug}`}
                    className="kmd-btn-gradient inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                  >
                    <span>Open Event Page</span>
                    <ArrowUpRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
                  </Link>
                  {spotlight.external_url ? (
                    <a
                      href={spotlight.external_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="kmd-btn-glass inline-flex h-11 items-center gap-2 rounded-full px-6 text-sm font-medium"
                    >
                      <span>{spotlight.cta_label || 'Watch Stream'}</span>
                      <ArrowUpRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
                    </a>
                  ) : null}
                </div>
              </div>
            </div>
          </div>
        </div>
      ) : null}

      {otherLive.length > 0 ? (
        <div className="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
          {otherLive.map((event) => (
            <LiveEventCard key={event.slug} event={event} />
          ))}
        </div>
      ) : null}

      {/* UPCOMING EVENTS */}
      {data.upcoming.length > 0 ? (
        <div className="mt-16">
          <div className="mb-6 flex items-baseline justify-between gap-4 border-b border-border pb-3">
            <h2 className="font-serif text-2xl font-medium text-fg md:text-3xl">
              Upcoming Schedule
            </h2>
            <span className="font-mono text-xs text-fg-muted tabular-nums">
              {data.upcoming.length} scheduled
            </span>
          </div>
          <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            {data.upcoming.map((event) => (
              <LiveEventCard key={event.slug} event={event} />
            ))}
          </div>
        </div>
      ) : null}

      {/* PAST EVENTS / REPLAYS */}
      {data.ended.length > 0 ? (
        <div className="mt-16">
          <div className="mb-6 flex items-baseline justify-between gap-4 border-b border-border pb-3">
            <h2 className="font-serif text-2xl font-medium text-fg md:text-3xl">
              Past Events &amp; Replays
            </h2>
            <span className="font-mono text-xs text-fg-muted tabular-nums">
              {data.ended.length} archived
            </span>
          </div>
          <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            {data.ended.map((event) => (
              <LiveEventCard key={event.slug} event={event} />
            ))}
          </div>
        </div>
      ) : null}
    </section>
  );
}
