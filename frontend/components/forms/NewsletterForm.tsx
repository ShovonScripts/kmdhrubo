'use client';

import { useActionState } from 'react';
import { ArrowRight, CheckCircle2, Loader2 } from 'lucide-react';
import { subscribeNewsletter, type NewsletterState } from '@/app/newsletter/actions';

const initialState: NewsletterState = { status: 'idle' };

export function NewsletterForm() {
  const [state, formAction, pending] = useActionState(subscribeNewsletter, initialState);

  if (state.status === 'success') {
    return (
      <div
        role="status"
        className="inline-flex items-center gap-2 rounded-xl border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] px-3.5 py-2.5 text-xs text-fg"
      >
        <CheckCircle2 className="h-4 w-4 shrink-0 text-fg" aria-hidden="true" />
        <span>{state.message}</span>
      </div>
    );
  }

  return (
    <form action={formAction} className="w-full max-w-sm">
      <label
        htmlFor="footer-newsletter-email"
        className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted"
      >
        Newsletter
      </label>
      <p className="mt-1 text-xs text-fg-secondary">
        Dispatches, essays, and research notes—delivered occasionally.
      </p>
      <div className="mt-3 flex items-center gap-2">
        <input
          id="footer-newsletter-email"
          name="email"
          type="email"
          required
          maxLength={191}
          placeholder="you@example.com"
          className="h-10 min-w-0 flex-1 rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] px-4 text-xs text-fg placeholder:text-fg-muted/70 transition-[border-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:outline-none"
        />
        <button
          type="submit"
          disabled={pending}
          aria-label="Subscribe to newsletter"
          className="kmd-btn-gradient inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full border px-4 text-xs font-medium disabled:opacity-50"
        >
          {pending ? (
            <Loader2 className="h-3.5 w-3.5 animate-spin" aria-hidden="true" />
          ) : (
            <>
              <span>Subscribe</span>
              <ArrowRight className="h-3.5 w-3.5" aria-hidden="true" />
            </>
          )}
        </button>
      </div>
      {state.status === 'error' && state.message ? (
        <p role="alert" className="mt-2 text-xs text-fg-secondary">
          {state.message}
        </p>
      ) : null}
    </form>
  );
}
