import { ArrowUpRight, Calendar, MapPin, Play, Radio } from 'lucide-react';
import Link from 'next/link';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import type { LiveEventSummaryDto } from '@/lib/api/schemas';

export function formatEventDate(value: string | null | undefined, timezone = 'Asia/Dhaka'): string | null {
  if (!value) return null;
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return null;
  try {
    return date.toLocaleString('en-US', {
      timeZone: timezone,
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
    });
  } catch {
    return date.toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
    });
  }
}

export function LiveEventStateBadge({ state }: { state: LiveEventSummaryDto['state'] }) {
  if (state === 'live') {
    return (
      <span className="inline-flex items-center gap-1.5 rounded-full border border-red-500/40 bg-red-600/90 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-[0.12em] text-white backdrop-blur-md">
        <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-white" aria-hidden="true" />
        <span>Live Now</span>
      </span>
    );
  }
  if (state === 'upcoming') {
    return (
      <span className="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-black/65 px-2.5 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-white backdrop-blur-md">
        <Calendar className="h-3 w-3" strokeWidth={1.7} aria-hidden="true" />
        <span>Upcoming</span>
      </span>
    );
  }
  return (
    <span className="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-black/55 px-2.5 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-white/85 backdrop-blur-md">
      <span>Replay</span>
    </span>
  );
}

export function LiveEventCard({ event }: { event: LiveEventSummaryDto }) {
  const formattedDate = formatEventDate(event.starts_at, event.timezone);
  const ytThumb = event.youtube_id
    ? `https://i.ytimg.com/vi/${event.youtube_id}/hqdefault.jpg`
    : null;

  return (
    <article className="kmd-glass kmd-card-hover kmd-reveal group flex flex-col overflow-hidden rounded-2xl">
      <Link href={`/live-events/${event.slug}`} className="relative block overflow-hidden border-b border-[var(--glass-border)] bg-neutral-950">
        {event.cover ? (
          <ResponsiveImage
            media={event.cover}
            alt={event.title}
            sizes="(max-width: 768px) 100vw, 420px"
            className="aspect-video w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
          />
        ) : ytThumb ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={ytThumb}
            alt={event.title}
            className="aspect-video w-full object-cover transition-transform duration-500 ease-[var(--ease-out)] group-hover:scale-[1.03]"
          />
        ) : (
          <div className="flex aspect-video w-full items-center justify-center bg-surface text-fg-muted">
            <Radio className="h-8 w-8 opacity-40" strokeWidth={1.3} aria-hidden="true" />
          </div>
        )}

        <div className="absolute top-3 left-3">
          <LiveEventStateBadge state={event.state} />
        </div>

        {event.youtube_id ? (
          <span
            aria-hidden="true"
            className="absolute right-3 bottom-3 inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/25 bg-black/65 text-white backdrop-blur-md transition-transform duration-200 group-hover:scale-110"
          >
            <Play className="h-3.5 w-3.5 fill-current pl-0.5" />
          </span>
        ) : null}
      </Link>

      <div className="flex flex-1 flex-col justify-between p-5">
        <div>
          {formattedDate ? (
            <p className="inline-flex items-center gap-1.5 font-mono text-[11px] uppercase tracking-[0.06em] text-fg-muted">
              <Calendar className="h-3.5 w-3.5 shrink-0" strokeWidth={1.5} aria-hidden="true" />
              <span>{formattedDate}</span>
            </p>
          ) : null}

          <h3 className="mt-2.5 font-serif text-xl font-medium leading-snug text-fg">
            <Link
              href={`/live-events/${event.slug}`}
              className="underline-offset-4 group-hover:underline"
            >
              {event.title}
            </Link>
          </h3>

          {event.summary ? (
            <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-fg-secondary">
              {event.summary}
            </p>
          ) : null}
        </div>

        <div className="mt-4 flex items-center justify-between gap-3 border-t border-[var(--glass-border)] pt-3 text-xs text-fg-muted">
          <span className="inline-flex min-w-0 items-center gap-1.5 truncate">
            {event.platform ? (
              <>
                <Radio className="h-3.5 w-3.5 shrink-0" strokeWidth={1.5} aria-hidden="true" />
                <span className="truncate">{event.platform}</span>
              </>
            ) : event.location ? (
              <>
                <MapPin className="h-3.5 w-3.5 shrink-0" strokeWidth={1.5} aria-hidden="true" />
                <span className="truncate">{event.location}</span>
              </>
            ) : (
              <span>Live Event</span>
            )}
          </span>
          <Link
            href={`/live-events/${event.slug}`}
            className="inline-flex shrink-0 items-center gap-1 font-medium text-fg hover:opacity-75"
          >
            <span>{event.state === 'live' ? 'Watch' : 'Details'}</span>
            <ArrowUpRight className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
          </Link>
        </div>
      </div>
    </article>
  );
}
