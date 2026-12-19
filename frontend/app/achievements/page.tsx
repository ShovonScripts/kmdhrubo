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
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Honours & Milestones
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Achievements
      </h1>

      {items.length === 0 ? (
        <p className="mt-10 text-sm text-fg-muted">Nothing published here yet.</p>
      ) : (
        <div className="mt-12 divide-y divide-border border-t border-b border-border">
          {items.map((item) => (
            <article key={item.slug} className="grid grid-cols-1 gap-2 py-6 md:grid-cols-12">
              <div className="text-xs tabular-nums text-fg-muted md:col-span-3">
                {item.achieved_on} · {item.type.toUpperCase()}
              </div>
              <div className="md:col-span-9">
                <h2 className="font-serif text-xl font-medium">
                  {item.url ? (
                    <a
                      href={item.url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="hover:underline"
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
