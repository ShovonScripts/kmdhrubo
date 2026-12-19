import type { Metadata } from 'next';
import { z } from 'zod';
import { apiGet } from '@/lib/api/client';
import { AchievementSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Achievements',
  description: 'Awards, fellowships, scholarships, and academic recognitions.',
};

export default async function AchievementsPage() {
  const items = await apiGet('/achievements', {
    schema: z.array(AchievementSchema),
    tags: ['achievements'],
    revalidate: 300,
  });

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <h1 className="font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Achievements
      </h1>
      <p className="mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Fellowships, awards, scholarships, and academic milestones.
      </p>

      {items.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 space-y-3">
          {items.map((item) => (
            <article
              key={item.slug}
              className="kmd-card-hover grid grid-cols-1 gap-2 rounded-[4px] border border-border bg-bg p-6 hover:border-border-strong hover:bg-surface md:grid-cols-12"
            >
              <div className="text-xs tabular-nums text-fg-muted md:col-span-3">
                <span>{item.achieved_on}</span>
                <span className="ml-2 font-medium text-accent capitalize">{item.type}</span>
              </div>
              <div className="md:col-span-9">
                <h2 className="font-serif text-xl font-medium">
                  {item.url ? (
                    <a
                      href={item.url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-accent underline-offset-4 hover:underline"
                    >
                      {item.title} ↗
                    </a>
                  ) : (
                    item.title
                  )}
                </h2>
                {item.issuer ? (
                  <p className="mt-1 text-sm text-fg-secondary">{item.issuer}</p>
                ) : null}
                {item.description ? (
                  <p className="mt-2 text-sm text-fg-secondary">{item.description}</p>
                ) : null}
              </div>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
