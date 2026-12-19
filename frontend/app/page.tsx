import { ArrowRight } from 'lucide-react';
import Link from 'next/link';
import { PostCard } from '@/components/content/PostCard';
import { apiGet } from '@/lib/api/client';
import { HomeSchema } from '@/lib/api/schemas';

export const dynamic = 'force-dynamic';

async function getHomeData() {
  try {
    return await apiGet('/home', {
      schema: HomeSchema,
      tags: ['home'],
      revalidate: 3600,
    });
  } catch {
    return { sections: [] };
  }
}

export default async function Home() {
  const { sections } = await getHomeData();

  if (sections.length === 0) {
    return (
      <section className="mx-auto max-w-[1200px] px-5 py-20 md:px-8 md:py-28 xl:px-12">
        <div className="kmd-glass max-w-3xl rounded-2xl p-8 md:p-12">
          <h1 className="kmd-stagger-1 font-serif text-5xl font-medium leading-[1.02] tracking-[-0.025em] text-fg md:text-7xl">
            KM Dhrubo
          </h1>
          <p className="kmd-stagger-2 mt-6 max-w-[56ch] font-serif text-xl leading-[1.55] text-fg-secondary md:text-2xl">
            Journalist, researcher, author, talk-show host and photographer.
          </p>
          <div className="kmd-stagger-3 mt-10 flex flex-wrap gap-3">
            <Link
              href="/blog"
              className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
            >
              <span>Read articles</span>
              <ArrowRight
                className="h-4 w-4 transition-transform duration-200 ease-[var(--ease-out)] group-hover:translate-x-1"
                strokeWidth={1.6}
                aria-hidden="true"
              />
            </Link>
            <Link
              href="/about"
              className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
            >
              About
            </Link>
          </div>
        </div>
      </section>
    );
  }

  return (
    <div>
      {sections.map((section) => {
        if (section.type === 'hero') {
          const headline = String(section.config?.headline ?? section.title ?? 'KM Dhrubo');
          const intro = String(section.config?.intro ?? section.description ?? '');
          return (
            <section
              key={section.id}
              className="mx-auto max-w-[1200px] border-b border-border/70 px-5 py-16 md:px-8 md:py-24 xl:px-12"
            >
              <div className="kmd-glass max-w-3xl rounded-2xl p-8 md:p-12">
                <h1 className="kmd-stagger-1 font-serif text-5xl font-medium leading-[1.02] tracking-[-0.028em] text-fg md:text-7xl">
                  {headline}
                </h1>
                {intro ? (
                  <p className="kmd-stagger-2 mt-6 font-serif text-xl leading-[1.55] text-fg-secondary md:text-2xl">
                    {intro}
                  </p>
                ) : null}

                {section.designations && section.designations.length > 0 ? (
                  <div className="kmd-stagger-3 mt-6 flex flex-wrap gap-2">
                    {section.designations.map((role) => (
                      <span
                        key={role}
                        className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary"
                      >
                        {role}
                      </span>
                    ))}
                  </div>
                ) : null}

                <div className="kmd-stagger-4 mt-9 flex flex-wrap gap-3">
                  <Link
                    href="/blog"
                    className="kmd-btn-gradient group inline-flex h-11 items-center gap-2 rounded-full border px-6 text-sm font-medium"
                  >
                    <span>Read articles</span>
                    <ArrowRight
                      className="h-4 w-4 transition-transform duration-200 ease-[var(--ease-out)] group-hover:translate-x-1"
                      strokeWidth={1.6}
                      aria-hidden="true"
                    />
                  </Link>
                  <Link
                    href="/contact"
                    className="kmd-btn-glass inline-flex h-11 items-center rounded-full px-6 text-sm font-medium"
                  >
                    Get in touch
                  </Link>
                </div>
              </div>
            </section>
          );
        }

        if (section.type === 'featured_posts' || section.type === 'latest_posts') {
          const [lead, ...rest] = section.items;
          return (
            <section
              key={section.id}
              className="mx-auto max-w-[1200px] border-b border-border/70 px-5 py-16 md:px-8 md:py-20 xl:px-12"
            >
              <div className="flex items-baseline justify-between gap-4">
                {section.title ? (
                  <h2 className="font-serif text-2xl font-medium tracking-[-0.015em] text-fg md:text-3xl">
                    {section.title}
                  </h2>
                ) : null}
                <Link
                  href="/blog"
                  className="kmd-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium text-fg-secondary hover:text-fg"
                >
                  <span>View all</span>
                  <ArrowRight className="h-3 w-3" strokeWidth={1.6} aria-hidden="true" />
                </Link>
              </div>

              {section.items.length === 0 ? (
                <p className="mt-6 text-sm text-fg-muted">Nothing published here yet.</p>
              ) : section.type === 'featured_posts' && lead && rest.length > 0 ? (
                <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                  <div className="lg:col-span-7">
                    <PostCard post={lead} variant="lead" />
                  </div>
                  <div className="grid grid-cols-1 gap-6 lg:col-span-5">
                    {rest.map((post) => (
                      <PostCard key={post.slug} post={post} />
                    ))}
                  </div>
                </div>
              ) : (
                <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                  {section.items.map((post) => (
                    <PostCard key={post.slug} post={post} />
                  ))}
                </div>
              )}
            </section>
          );
        }

        return null;
      })}
    </div>
  );
}
