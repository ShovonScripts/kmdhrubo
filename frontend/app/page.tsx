import { getServerEnv } from '@/lib/env';

export default function Home() {
  const env = getServerEnv();

  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Phase 0 · Foundation
      </p>
      <h1 className="mt-4 font-serif text-5xl font-medium leading-[1.02] tracking-[-0.025em] text-fg md:text-7xl">
        KM Dhrubo
      </h1>
      <p className="mt-6 max-w-[60ch] font-serif text-xl leading-[1.45] text-fg-secondary">
        Journalist, researcher, author, talk-show host and photographer.
      </p>
      <div className="mt-10 border-t border-border pt-6 text-xs text-fg-muted">
        <span>Site: {env.NEXT_PUBLIC_SITE_URL}</span>
      </div>
    </section>
  );
}
