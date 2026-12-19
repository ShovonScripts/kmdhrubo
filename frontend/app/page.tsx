import Link from 'next/link';
import { PostCard } from '@/components/content/PostCard';
import { apiGet } from '@/lib/api/client';
import { HomeSchema } from '@/lib/api/schemas';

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
        <h1 className="font-serif text-5xl font-medium leading-[1.02] tracking-[-0.025em] text-fg md:text-7xl">
          KM Dhrubo
        </h1>
        <p className="mt-6 max-w-[56ch] font-serif text-xl leading-[1.55] text-fg-secondary md:text-2xl">
          Journalist, researcher, author, talk-show host and photographer.
        </p>
        <div className="mt-10 flex flex-wrap gap-3">
          <Link
            href="/blog"
            className="inline-flex h-11 items-center rounded-[4px] border border-inverse-bg bg-inverse-bg px-6 text-sm font-medium text-inverse-fg transition-[background-color,color,transform] duration-150 ease-out hover:bg-transparent hover:text-fg active:scale-[0.98]"
          >
            Read articles
          </Link>
          <Link
            href="/about"
            className="inline-flex h-11 items-center rounded-[4px] border border-border-strong bg-surface px-6 text-sm font-medium text-fg transition-[background-color,transform] duration-150 ease-out hover:bg-surface-2 active:scale-[0.98]"
          >
            About
          </Link>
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
              className="mx-auto max-w-[1200px] border-b border-border px-5 py-16 md:px-8 md:py-24 xl:px-12"
            >
              <div className="max-w-3xl">
                <h1 className="font-serif text-5xl font-medium leading-[1.02] tracking-[-0.028em] text-fg md:text-7xl">
                  {headline}
                </h1>
                {intro ? (
                  <p className="mt-6 font-serif text-xl leading-[1.55] text-fg-secondary md:text-2xl">
                    {intro}
                  </p>
                ) : null}

                {section.designations && section.designations.length > 0 ? (
                  <div className="mt-6 flex flex-wrap gap-2">
                    {section.designations.map((role) => (
                      <span
                        key={role}
                        className="rounded-full border border-border bg-surface px-3 py-1 text-xs text-fg-secondary"
                      >
                        {role}
                      </span>
                    ))}
                  </div>
                ) : null}

                <div className="mt-9 flex flex-wrap gap-3">
                  <Link
                    href="/blog"
                    className="inline-flex h-11 items-center rounded-[4px] border border-inverse-bg bg-inverse-bg px-6 text-sm font-medium text-inverse-fg transition-[background-color,color,transform] duration-150 ease-out hover:bg-transparent hover:text-fg active:scale-[0.98]"
                  >
                    Read articles
                  </Link>
                  <Link
                    href="/contact"
                    className="inline-flex h-11 items-center rounded-[4px] border border-border-strong bg-surface px-6 text-sm font-medium text-fg transition-[background-color,transform] duration-150 ease-out hover:bg-surface-2 active:scale-[0.98]"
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
              className="mx-auto max-w-[1200px] border-b border-border px-5 py-16 md:px-8 md:py-20 xl:px-12"
            >
              <div className="flex items-baseline justify-between gap-4">
                {section.title ? (
                  <h2 className="font-serif text-2xl font-medium tracking-[-0.015em] text-fg md:text-3xl">
                    {section.title}
                  </h2>
                ) : null}
                <Link
                  href="/blog"
                  className="text-xs font-medium text-fg-muted underline-offset-4 transition-colors hover:text-fg hover:underline"
                >
                  View all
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
