'use client';

import { Play } from 'lucide-react';
import { useState } from 'react';

type Props = {
  videoId: string;
  start?: number;
  title?: string;
  caption?: string;
};

export function YoutubeFacade({
  videoId,
  start = 0,
  title = 'Embedded YouTube video',
  caption,
}: Props) {
  const [loaded, setLoaded] = useState(false);

  const src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(videoId)}?rel=0&autoplay=1${start > 0 ? `&start=${start}` : ''}`;

  return (
    <figure className="my-8">
      <div className="relative aspect-video w-full overflow-hidden border border-border bg-surface">
        {loaded ? (
          <iframe
            src={src}
            title={title}
            allow="encrypted-media; picture-in-picture; fullscreen"
            allowFullScreen
            referrerPolicy="strict-origin-when-cross-origin"
            loading="lazy"
            className="h-full w-full border-0"
          />
        ) : (
          <button
            type="button"
            onClick={() => setLoaded(true)}
            aria-label={`Play video: ${title}`}
            className="group relative flex h-full w-full items-center justify-center bg-surface text-fg transition-colors hover:bg-surface-2"
          >
            <span className="inline-flex h-14 w-14 items-center justify-center border border-border-strong bg-inverse-bg text-inverse-fg transition-transform group-hover:scale-105">
              <Play className="h-5 w-5" strokeWidth={1.5} aria-hidden="true" />
            </span>
          </button>
        )}
      </div>
      {caption ? (
        <figcaption className="mt-2 font-sans text-[13px] leading-[1.45] text-fg-muted">
          {caption}
        </figcaption>
      ) : null}
    </figure>
  );
}
