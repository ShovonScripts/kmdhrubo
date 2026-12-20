import Link from 'next/link';
import { getServerEnv } from '@/lib/env';

export const dynamic = 'force-dynamic';

type Props = {
  searchParams: Promise<{ token?: string }>;
};

export default async function NewsletterUnsubscribePage({ searchParams }: Props) {
  const { token } = await searchParams;
  let unsubscribed = false;

  if (token && token.length >= 10) {
    try {
      const { API_BASE_URL } = getServerEnv();
      const base = API_BASE_URL.replace(/\/$/, '');
      const res = await fetch(`${base}/newsletter/unsubscribe`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({ token }),
        cache: 'no-store',
      });
      unsubscribed = res.ok;
    } catch {
      unsubscribed = false;
    }
  }

  return (
    <section className="mx-auto max-w-[640px] px-5 py-20 md:px-8 md:py-28">
      <div className="kmd-glass rounded-2xl p-8 md:p-10">
        <p className="font-mono text-[11px] uppercase tracking-[0.12em] text-fg-muted">
          Newsletter
        </p>
        <h1 className="mt-3 font-serif text-3xl font-medium tracking-[-0.02em] text-fg">
          {unsubscribed ? 'You have been unsubscribed' : 'Unable to process request'}
        </h1>
        <p className="mt-4 text-sm leading-relaxed text-fg-secondary">
          {unsubscribed
            ? 'Your email address has been removed from future dispatches.'
            : 'That unsubscribe link is invalid or incomplete.'}
        </p>
        <Link
          href="/"
          className="kmd-btn-glass mt-6 inline-flex h-10 items-center rounded-full px-5 text-xs font-medium"
        >
          Back to Home
        </Link>
      </div>
    </section>
  );
}
