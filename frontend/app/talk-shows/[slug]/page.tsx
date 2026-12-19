import type { Metadata } from 'next';
import { YoutubeFacade } from '@/components/media/YoutubeFacade';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { apiGet } from '@/lib/api/client';
import { TalkShowDetailSchema } from '@/lib/api/schemas';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const show = await apiGet(`/talk-shows/${slug}`, {
    schema: TalkShowDetailSchema,
    tags: [`talk-show:${slug}`],
    revalidate: 3600,
  });

  return {
    title: show.headline,
    description: show.subheadline ?? undefined,
  };
}

export default async function TalkShowDetailPage({ params }: Props) {
  const { slug } = await params;
  const show = await apiGet(`/talk-shows/${slug}`, {
    schema: TalkShowDetailSchema,
    tags: [`talk-show:${slug}`],
    revalidate: 3600,
  });

  return (
    <article className="mx-auto max-w-[960px] px-5 py-16 md:px-8 md:py-24">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        {show.program_name ?? 'Talk Show'} · {show.show_date}
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        {show.headline}
      </h1>
      {show.subheadline ? (
        <p className="kmd-stagger-3 mt-4 font-serif text-xl text-fg-secondary">{show.subheadline}</p>
      ) : null}

      {show.youtube_id ? (
        <YoutubeFacade videoId={show.youtube_id} title={show.headline} />
      ) : null}

      <div className="mt-8">
        <RichTextRenderer content={show.description} />
      </div>
    </article>
  );
}
