import { ArrowLeft, ArrowUpRight, Calendar, MapPin, Radio } from 'lucide-react';
import type { Metadata } from 'next';
import Link from 'next/link';
import { formatEventDate, LiveEventStateBadge } from '@/components/content/LiveEventCard';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { YoutubeFacade } from '@/components/media/YoutubeFacade';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { apiGet } from '@/lib/api/client';
import { LiveEventDetailSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const event = await apiGet(`/live-events/${slug}`, {
    schema: LiveEventDetailSchema,
    tags: [`live-event:${slug}`, 'live-events'],
    revalidate: 60,
  });

  return {
    title: event.title,
    description: event.summary ?? undefined,
  };
}

export default async function LiveEventDetailPage({ params }: Props) {
  const { slug } = await params;
  const event = await apiGet(`/live-events/${slug}`, {
    schema: LiveEventDetailSchema,
    tags: [`live-event:${slug}`, 'live-events'],
    revalidate: 60,
  });

  const startFormatted = formatEventDate(event.starts_at, event.timezone);
  const endFormatted = formatEventDate(event.ends_at, event.timezone);

  return (
    <article className="mx-auto max-w-[960px] px-5 py-16 md:px-8 md:py-24">
      <Link
        href="/live-events"
        className="inline-flex items-center gap-1.5 text-xs font-medium text-fg-muted transition-colors hover:text-fg"
      >
        <ArrowLeft className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
        <span>All Live Events</span>
      </Link>

      <div className="mt-6 flex flex-wrap items-center gap-3">
        <LiveEventStateBadge state={event.state} />
        {event.platform ? (
          <span className="kmd-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium text-fg-secondary">
            <Radio className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
            <span>{event.platform}</span>
          </span>
        ) : null}
        {event.location ? (
          <span className="inline-flex items-center gap-1.5 text-xs text-fg-muted">
            <MapPin className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
            <span>{event.location}</span>
          </span>
        ) : null}
      </div>

      <h1 className="kmd-stagger-1 mt-4 font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
        {event.title}
      </h1>

      {startFormatted ? (
        <p className="mt-4 inline-flex flex-wrap items-center gap-2 font-mono text-xs text-fg-secondary">
          <Calendar className="h-4 w-4 text-fg-muted" strokeWidth={1.5} aria-hidden="true" />
          <span>{startFormatted}</span>
          {endFormatted ? <span>→ {endFormatted}</span> : null}
          <span className="text-fg-muted">({event.timezone})</span>
        </p>
      ) : null}

      {event.summary ? (
        <p className="mt-5 max-w-[65ch] font-serif text-xl leading-[1.55] text-fg-secondary">
          {event.summary}
        </p>
      ) : null}

      {event.youtube_id ? (
        <div className="mt-8 overflow-hidden rounded-2xl border border-[var(--glass-border)]">
          <YoutubeFacade videoId={event.youtube_id} title={event.title} />
        </div>
      ) : null}

      {event.cover ? (
        <div className="mt-8 overflow-hidden rounded-2xl border border-[var(--glass-border)]">
          <ResponsiveImage
            media={event.cover}
            alt={event.title}
            priority={!event.youtube_id}
            className="w-full object-cover"
          />
        </div>
      ) : null}

      {event.external_url ? (
        <div className="mt-8">
          <a
            href={event.external_url}
            target="_blank"
            rel="noopener noreferrer"
            className="kmd-btn-gradient inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
          >
            <span>{event.cta_label || (event.state === 'live' ? 'Watch Live Stream' : 'Event Link')}</span>
            <ArrowUpRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
          </a>
        </div>
      ) : null}

      {event.description ? (
        <div className="mt-10 border-t border-border pt-8">
          <RichTextRenderer content={event.description} />
        </div>
      ) : event.description_text ? (
        <div className="mt-10 border-t border-border pt-8">
          <p className="prose-editorial whitespace-pre-line">{event.description_text}</p>
        </div>
      ) : null}
    </article>
  );
}
