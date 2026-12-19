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
      <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
        <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
          KM Dhrubo
        </p>
        <h1 className="mt-4 font-serif text-5xl font-medium leading-[1.02] tracking-[-0.025em] text-fg md:text-7xl">
          KM Dhrubo
        </h1>
        <p className="mt-6 max-w-[60ch] font-serif text-xl leading-[1.45] text-fg-secondary">
          Journalist, researcher, author, talk-show host and photographer.
        </p>
        <div className="mt-10 flex flex-wrap gap-4">
          <Link
            href="/blog"
            className="inline-flex h-11 items-center border border-inverse-bg bg-inverse-bg px-6 text-sm font-medium text-inverse-fg transition-colors hover:bg-transparent hover:text-fg"
          >
            Read the work
          </Link>
          <Link
            href="/about"
            className="inline-flex h-11 items-center border border-border-strong px-6 text-sm font-medium text-fg transition-colors hover:bg-surface-2"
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
              {section.eyebrow ? (
                <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
                  {section.eyebrow}
                </p>
              ) : null}
              <h1 className="mt-4 font-serif text-5xl font-medium leading-[1.02] tracking-[-0.025em] text-fg md:text-7xl">
                {headline}
              </h1>
              {intro ? (
                <p className="mt-6 max-w-[60ch] font-serif text-xl leading-[1.45] text-fg-secondary">
                  {intro}
                </p>
              ) : null}
              {section.designations && section.designations.length > 0 ? (
                <p className="mt-4 text-xs uppercase tracking-[0.06em] text-fg-muted">
                  {section.designations.join(' · ')}
                </p>
              ) : null}
            </section>
          );
        }

        if (section.type === 'featured_posts' || section.type === 'latest_posts') {
          return (
            <section
              key={section.id}
              className="mx-auto max-w-[1200px] border-b border-border px-5 py-16 md:px-8 md:py-24 xl:px-12"
            >
              {section.eyebrow ? (
                <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
                  {section.eyebrow}
                </p>
              ) : null}
              {section.title ? (
                <h2 className="mt-2 font-serif text-3xl font-medium tracking-[-0.015em] text-fg">
                  {section.title}
                </h2>
              ) : null}
              {section.items.length > 0 ? (
                <div className="mt-10 grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-3">
                  {section.items.map((post) => (
                    <PostCard key={post.slug} post={post} />
                  ))}
                </div>
              ) : (
                <p className="mt-6 text-sm text-fg-muted">Nothing published here yet.</p>
              )}
            </section>
          );
        }

        return null;
      })}
    </div>
  );
}
