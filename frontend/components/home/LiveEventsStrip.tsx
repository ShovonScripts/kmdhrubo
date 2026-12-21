import { ArrowRight, Radio } from 'lucide-react';
import Link from 'next/link';
import { LiveEventCard } from '@/components/content/LiveEventCard';
import { apiGet } from '@/lib/api/client';
import { LiveEventsResponseSchema } from '@/lib/api/schemas';

export async function LiveEventsStrip() {
  let events: { live: import('@/lib/api/schemas').LiveEventSummaryDto[]; upcoming: import('@/lib/api/schemas').LiveEventSummaryDto[] } = {
    live: [],
    upcoming: [],
  };

  try {
    const data = await apiGet('/live-events', {
      schema: LiveEventsResponseSchema,
      tags: ['live-events', 'home'],
      revalidate: 60,
    });
    events = { live: data.live, upcoming: data.upcoming };
  } catch {
    return null;
  }

  const featured = [...events.live, ...events.upcoming].slice(0, 3);
  if (featured.length === 0) {
    return null;
  }

  const hasLive = events.live.length > 0;

  return (
    <section className="mx-auto max-w-[1200px] border-b border-border/70 px-5 py-14 md:px-8 md:py-16 xl:px-12">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          {hasLive ? (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-3 py-1 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-white">
              <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-white" aria-hidden="true" />
              <span>Live Now</span>
            </span>
          ) : (
            <span className="kmd-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-fg-secondary">
              <Radio className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
              <span>Upcoming</span>
            </span>
          )}
          <h2 className="font-serif text-2xl font-medium tracking-[-0.015em] text-fg md:text-3xl">
            Live Events
          </h2>
        </div>

        <Link
          href="/live-events"
          className="kmd-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
        >
          <span>All events</span>
          <ArrowRight className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
        </Link>
      </div>

      <div className="mt-7 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        {featured.map((event) => (
          <LiveEventCard key={event.slug} event={event} />
        ))}
      </div>
    </section>
  );
}
