import { ArrowUpRight } from 'lucide-react';
import type { Metadata } from 'next';
import { z } from 'zod';
import { BannerSlot } from '@/components/common/BannerSlot';
import { getBanner } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';
import { AchievementSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Achievements',
  description: 'Awards, fellowships, scholarships, and academic recognitions.',
};

export default async function AchievementsPage() {
  const [items, banner] = await Promise.all([
    apiGet('/achievements', {
      schema: z.array(AchievementSchema),
      tags: ['achievements'],
      revalidate: 300,
    }),
    getBanner('page_achievements'),
  ]);

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <BannerSlot banner={banner} variant="page-header" />
      <h1 className="kmd-stagger-1 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Achievements
      </h1>
      <p className="kmd-stagger-2 mt-3 max-w-[56ch] text-sm text-fg-secondary">
        Fellowships, awards, scholarships, and academic milestones.
      </p>

      {items.length === 0 ? (
        <div className="kmd-glass kmd-stagger-3 mt-10 rounded-xl p-8">
          <p className="text-sm text-fg-muted">Nothing published here yet.</p>
        </div>
      ) : (
        <div className="mt-12 space-y-3.5">
          {items.map((item) => (
            <article
              key={item.slug}
              className="kmd-glass kmd-card-hover kmd-reveal group grid grid-cols-1 gap-3 rounded-xl p-6 md:grid-cols-12 md:items-start"
            >
              <div className="flex flex-wrap items-center gap-2 text-xs tabular-nums text-fg-muted md:col-span-3">
                <span>{item.achieved_on}</span>
                <span className="kmd-glass-pill rounded-full px-2.5 py-0.5 text-[11px] font-medium capitalize text-fg-secondary">
                  {item.type}
                </span>
              </div>
              <div className="md:col-span-9">
                <h2 className="font-serif text-xl font-medium text-fg">
                  {item.url ? (
                    <a
                      href={item.url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-baseline gap-1.5 underline-offset-4 group-hover:underline"
                    >
                      <span>{item.title}</span>
                      <ArrowUpRight
                        className="h-4 w-4 shrink-0 text-fg-muted transition-[transform,color] duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                        strokeWidth={1.6}
                        aria-hidden="true"
                      />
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
