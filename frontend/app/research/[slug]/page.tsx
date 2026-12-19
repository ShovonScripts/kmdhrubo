import { Download } from 'lucide-react';
import type { Metadata } from 'next';
import { CitationBox } from '@/components/content/CitationBox';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { apiGet } from '@/lib/api/client';
import { ResearchDetailSchema } from '@/lib/api/schemas';

type Props = {
  params: Promise<{ slug: string }>;
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const item = await apiGet(`/research/${slug}`, {
    schema: ResearchDetailSchema,
    tags: [`research:${slug}`],
    revalidate: 3600,
  });

  return {
    title: item.title,
    description: item.abstract_text ?? undefined,
  };
}

export default async function ResearchDetailPage({ params }: Props) {
  const { slug } = await params;
  const item = await apiGet(`/research/${slug}`, {
    schema: ResearchDetailSchema,
    tags: [`research:${slug}`],
    revalidate: 3600,
  });

  return (
    <article className="mx-auto max-w-[960px] px-5 py-16 md:px-8 md:py-24">
      <p className="kmd-stagger-1 text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        {item.type.replace('_', ' ')} · {item.research_status.replace('_', ' ')}
      </p>
      <h1 className="kmd-stagger-2 mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        {item.title}
      </h1>
      {item.venue ? (
        <p className="kmd-stagger-3 mt-3 text-sm text-fg-secondary">{item.venue}</p>
      ) : null}

      {item.doi_url ? (
        <p className="mt-3 text-xs">
          DOI:{' '}
          <a
            href={item.doi_url}
            target="_blank"
            rel="noopener noreferrer"
            className="underline"
          >
            {item.doi} ↗
          </a>
        </p>
      ) : null}

      <div className="mt-10">
        {item.abstract ? (
          <RichTextRenderer content={item.abstract} />
        ) : item.abstract_text ? (
          <p className="prose-editorial">{item.abstract_text}</p>
        ) : null}
      </div>

      {item.files.length > 0 ? (
        <section className="kmd-reveal mt-12 border-t border-[var(--glass-border)] pt-8">
          <h2 className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
            Files & Downloads
          </h2>
          <ul className="mt-4 space-y-3">
            {item.files.map((file) => (
              <li
                key={file.id}
                className="kmd-glass kmd-card-hover flex flex-wrap items-center justify-between gap-4 rounded-xl p-4"
              >
                <div>
                  <p className="text-sm font-medium text-fg">{file.label}</p>
                  <p className="text-xs tabular-nums text-fg-muted">
                    {file.file_kind.toUpperCase()} · {file.download_count} downloads
                  </p>
                </div>
                <a
                  href={file.download_url}
                  className="kmd-btn-gradient inline-flex items-center gap-1.5 rounded-full border px-4 py-2 text-xs font-medium"
                >
                  <Download className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                  <span>Download</span>
                </a>
              </li>
            ))}
          </ul>
        </section>
      ) : null}

      <div className="mt-12">
        <CitationBox citationText={item.citation_text} bibtex={item.citation_bibtex} />
      </div>
    </article>
  );
}
