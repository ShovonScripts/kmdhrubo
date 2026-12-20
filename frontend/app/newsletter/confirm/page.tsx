import Link from 'next/link';
import { getServerEnv } from '@/lib/env';

export const dynamic = 'force-dynamic';

type Props = {
  searchParams: Promise<{ token?: string }>;
};

export default async function NewsletterConfirmPage({ searchParams }: Props) {
  const { token } = await searchParams;
  let confirmed = false;

  if (token && token.length >= 10) {
    try {
      const { API_BASE_URL } = getServerEnv();
      const base = API_BASE_URL.replace(/\/$/, '');
      const res = await fetch(`${base}/newsletter/confirm`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({ token }),
        cache: 'no-store',
      });
      if (res.ok) {
        const json = (await res.json()) as { data?: { confirmed?: boolean } };
        confirmed = Boolean(json.data?.confirmed);
      }
    } catch {
      confirmed = false;
    }
  }

  return (
    <section className="mx-auto max-w-[640px] px-5 py-20 md:px-8 md:py-28">
      <div className="kmd-glass rounded-2xl p-8 md:p-10">
        <p className="font-mono text-[11px] uppercase tracking-[0.12em] text-fg-muted">
          Newsletter
        </p>
        <h1 className="mt-3 font-serif text-3xl font-medium tracking-[-0.02em] text-fg">
          {confirmed ? 'Subscription confirmed' : 'Invalid or expired link'}
        </h1>
        <p className="mt-4 text-sm leading-relaxed text-fg-secondary">
          {confirmed
            ? 'Thank you for confirming your email address. You will receive occasional dispatches and essays.'
            : 'We could not verify that confirmation token. You can subscribe again from the footer below.'}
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
