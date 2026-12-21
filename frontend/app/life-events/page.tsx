import { ArrowUpRight, CalendarDays, MapPin, Sparkles, Video } from 'lucide-react';
import type { Metadata } from 'next';
import { z } from 'zod';
import { BannerSlot } from '@/components/common/BannerSlot';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { YoutubeFacade } from '@/components/media/YoutubeFacade';
import { getBanner } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';
import { LifeEventSchema, type LifeEventDto } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Life Events',
  description: 'A chronological timeline of milestones, fieldwork, stories, photos, and videos.',
};

function formatDate(value: string): string {
  const parsed = new Date(`${value}T00:00:00Z`);
  if (Number.isNaN(parsed.getTime())) return value;
  return parsed.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    timeZone: 'UTC',
  });
}

function getYear(value: string): string {
  return value.slice(0, 4) || 'Undated';
}

function groupByYear(events: LifeEventDto[]): Array<{ year: string; items: LifeEventDto[] }> {
  const groups = new Map<string, LifeEventDto[]>();
  for (const event of events) {
    const year = getYear(event.event_date);
    const list = groups.get(year) ?? [];
    list.push(event);
    groups.set(year, list);
  }
  return Array.from(groups.entries()).map(([year, items]) => ({ year, items }));
}

export default async function LifeEventsPage() {
  const [events, banner] = await Promise.all([
    apiGet('/life-events', {
      schema: z.array(LifeEventSchema),
      tags: ['life-events'],
      revalidate: 300,
    }).catch(() => [] as LifeEventDto[]),
    getBanner('page_life_events'),
  ]);

  const yearGroups = groupByYear(events);
  const videoCount = events.filter((e) => Boolean(e.youtube_id)).length;
  const mediaCount = events.filter((e) => Boolean(e.cover_media) || e.gallery.length > 0).length;

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />

      {/* Editorial Masthead */}
      <header className="border-b border-border pb-10">
        <div className="kmd-stagger-1 flex flex-wrap items-center justify-between gap-4">
          <div className="inline-flex items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.14em] text-fg-muted">
            <span className="h-1.5 w-1.5 rounded-full bg-fg" aria-hidden="true" />
            <span>Chronicle &amp; Milestones</span>
          </div>
          {events.length > 0 ? (
            <div className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted tabular-nums">
              {events.length} {events.length === 1 ? 'Event' : 'Events'} · {yearGroups.length}{' '}
              {yearGroups.length === 1 ? 'Year' : 'Years'} · {mediaCount} Photo · {videoCount} Video
            </div>
          ) : null}
        </div>

        <h1 className="kmd-stagger-2 mt-4 font-serif text-4xl font-medium tracking-[-0.025em] text-fg md:text-5xl">
          Life Events
        </h1>
        <p className="kmd-stagger-2 mt-4 max-w-2xl text-base leading-relaxed text-fg-secondary">
          A dated chronicle of pivotal milestones, reporting journeys, appearances, and moments captured through photographs and video.
        </p>
      </header>

      {events.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-12 flex flex-col items-start gap-2 rounded-2xl p-8">
          <CalendarDays className="h-6 w-6 text-fg-muted" strokeWidth={1.5} aria-hidden="true" />
          <p className="font-serif text-lg text-fg">No life events published yet</p>
          <p className="text-sm text-fg-muted">
            Add dated milestones with photos or YouTube videos from the admin panel to build the timeline.
          </p>
        </div>
      ) : (
        <div className="mt-14 space-y-16">
          {yearGroups.map(({ year, items }) => (
            <div key={year} className="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-10">
              {/* Sticky Year Marker */}
              <div className="lg:col-span-2">
                <div className="lg:sticky lg:top-24">
                  <h2 className="font-serif text-3xl font-medium tracking-[-0.02em] text-fg tabular-nums md:text-4xl">
                    {year}
                  </h2>
                  <p className="mt-1 font-mono text-[11px] uppercase tracking-[0.1em] text-fg-muted tabular-nums">
                    {items.length} {items.length === 1 ? 'entry' : 'entries'}
                  </p>
                </div>
              </div>

              {/* Chronological Spine & Cards */}
              <div className="relative space-y-8 border-l border-border/80 pl-6 sm:pl-8 lg:col-span-10">
                {items.map((event) => {
                  const dateRange = event.end_date
                    ? `${formatDate(event.event_date)} — ${formatDate(event.end_date)}`
                    : formatDate(event.event_date);

                  return (
                    <article key={event.slug} className="kmd-reveal relative">
                      {/* Spine dot */}
                      <span
                        aria-hidden="true"
                        className={`absolute -left-[29px] top-6 h-2.5 w-2.5 rounded-full border-2 border-bg sm:-left-[37px] ${
                          event.is_featured ? 'bg-fg scale-125' : 'bg-fg-muted'
                        }`}
                      />

                      <div className="kmd-glass overflow-hidden rounded-2xl p-6 sm:p-8">
                        {/* Meta Row */}
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-fg-muted">
                          <span className="inline-flex items-center gap-1.5 font-mono text-[11px] font-medium uppercase tracking-[0.08em] text-fg tabular-nums">
                            <CalendarDays className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                            <span>{dateRange}</span>
                          </span>

                          <span className="kmd-glass-pill rounded-full px-2.5 py-0.5 text-[11px] font-medium text-fg-secondary">
                            {event.event_type_label}
                          </span>

                          {event.is_featured ? (
                            <span className="inline-flex items-center gap-1 rounded-full bg-inverse-bg px-2.5 py-0.5 text-[10px] font-medium uppercase tracking-[0.08em] text-inverse-fg">
                              <Sparkles className="h-2.5 w-2.5" strokeWidth={1.75} aria-hidden="true" />
                              <span>Featured</span>
                            </span>
                          ) : null}

                          {event.location ? (
                            <span className="inline-flex items-center gap-1 text-xs text-fg-secondary">
                              <MapPin className="h-3.5 w-3.5 shrink-0" strokeWidth={1.5} aria-hidden="true" />
                              <span>{event.location}</span>
                            </span>
                          ) : null}

                          {event.youtube_id ? (
                            <span className="inline-flex items-center gap-1 font-mono text-[10px] uppercase tracking-[0.08em] text-fg-muted">
                              <Video className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                              <span>Video</span>
                            </span>
                          ) : null}
                        </div>

                        {/* Title & Summary */}
                        <h3 className="mt-4 font-serif text-2xl font-medium leading-snug tracking-[-0.015em] text-fg sm:text-3xl">
                          {event.title}
                        </h3>

                        {event.summary ? (
                          <p className="mt-2.5 max-w-[66ch] font-serif text-lg leading-[1.52] text-fg-secondary">
                            {event.summary}
                          </p>
                        ) : null}

                        {/* Cover Image */}
                        {event.cover_media ? (
                          <div className="mt-6 overflow-hidden rounded-xl border border-[var(--glass-border)] bg-surface">
                            <ResponsiveImage
                              media={event.cover_media}
                              alt={event.cover_media.alt || event.title}
                              sizes="(max-width: 1024px) 100vw, 900px"
                              className="aspect-16/9 w-full object-cover"
                            />
                            {event.cover_media.caption ? (
                              <p className="border-t border-[var(--glass-border)] px-4 py-2 text-xs text-fg-muted">
                                {event.cover_media.caption}
                              </p>
                            ) : null}
                          </div>
                        ) : null}

                        {/* YouTube Embed Facade */}
                        {event.youtube_id ? (
                          <div className="mt-6">
                            <YoutubeFacade
                              videoId={event.youtube_id}
                              title={event.title}
                            />
                          </div>
                        ) : null}

                        {/* Full Story Description */}
                        {event.description ? (
                          <div className="mt-5 max-w-[70ch] whitespace-pre-line text-sm leading-[1.75] text-fg-secondary sm:text-[15px]">
                            {event.description}
                          </div>
                        ) : null}

                        {/* Gallery Grid */}
                        {event.gallery.length > 0 ? (
                          <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {event.gallery.map((media) => (
                              <div
                                key={media.id}
                                className="overflow-hidden rounded-xl border border-[var(--glass-border)] bg-surface"
                              >
                                <ResponsiveImage
                                  media={media}
                                  alt={media.alt || event.title}
                                  sizes="(max-width: 768px) 50vw, 280px"
                                  className="aspect-4/3 w-full object-cover"
                                />
                              </div>
                            ))}
                          </div>
                        ) : null}

                        {/* External link */}
                        {event.external_url ? (
                          <div className="mt-6 border-t border-[var(--glass-border)] pt-4">
                            <a
                              href={event.external_url}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="kmd-glass-pill inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-medium text-fg transition-colors hover:bg-inverse-bg hover:text-inverse-fg"
                            >
                              <span>Read more</span>
                              <ArrowUpRight className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                            </a>
                          </div>
                        ) : null}
                      </div>
                    </article>
                  );
                })}
              </div>
            </div>
          ))}
        </div>
      )}
    </section>
  );
}
