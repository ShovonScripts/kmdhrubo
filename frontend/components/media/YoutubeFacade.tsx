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
    <figure className="kmd-reveal my-8">
      <div className="kmd-glass relative aspect-video w-full overflow-hidden rounded-xl">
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
            className="group relative flex h-full w-full items-center justify-center bg-transparent text-fg transition-colors duration-300 hover:bg-surface/40"
          >
            <span className="kmd-btn-gradient inline-flex h-16 w-16 items-center justify-center rounded-full border transition-transform duration-300 ease-[var(--ease-out)] group-hover:scale-110 group-active:scale-95">
              <Play className="ml-0.5 h-5 w-5" strokeWidth={1.6} aria-hidden="true" />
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
