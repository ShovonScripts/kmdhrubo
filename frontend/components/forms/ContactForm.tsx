'use client';

import { useActionState, useState } from 'react';
import { AlertCircle, ArrowRight, CheckCircle2, Loader2 } from 'lucide-react';
import { submitContact, type ContactFormState } from '@/app/contact/actions';

type Props = {
  categories: string[];
};

const initialState: ContactFormState = { status: 'idle' };

const inputClassName =
  'mt-2 h-11 w-full rounded-xl border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-sm text-fg placeholder:text-fg-muted/70 backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)] focus:outline-none';

export function ContactForm({ categories }: Props) {
  const [state, formAction, pending] = useActionState(submitContact, initialState);
  const [startedAt] = useState(() => Math.floor(Date.now() / 1000));
  const [selectedCategory, setSelectedCategory] = useState(() => categories[0] ?? 'General Inquiry');
  const [messageLength, setMessageLength] = useState(0);
  const [dismissedSuccess, setDismissedSuccess] = useState(false);

  if (state.status === 'success' && !dismissedSuccess) {
    return (
      <div
        role="status"
        className="kmd-enter flex flex-col items-start gap-4 rounded-xl border border-[var(--glass-border)] bg-[var(--glass-bg)] p-6 sm:p-8"
      >
        <div className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] text-fg">
          <CheckCircle2 className="h-5 w-5" aria-hidden="true" />
        </div>
        <div>
          <h2 className="font-serif text-2xl font-medium tracking-[-0.015em] text-fg">
            Message received
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-fg-secondary">
            {state.message}
          </p>
        </div>
        <button
          type="button"
          onClick={() => {
            setDismissedSuccess(true);
            setMessageLength(0);
          }}
          className="mt-2 inline-flex h-9 items-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] px-4 text-xs font-medium text-fg transition-colors hover:border-[var(--glass-border-hover)]"
        >
          Send another message
        </button>
      </div>
    );
  }

  return (
    <form action={formAction} onSubmit={() => setDismissedSuccess(false)} className="space-y-6">
      <input type="hidden" name="_form_started_at" value={startedAt} />
      <input type="hidden" name="category" value={selectedCategory} />

      {/* Honeypot */}
      <div className="hidden" aria-hidden="true">
        <label htmlFor="website">Website</label>
        <input id="website" name="website" type="text" tabIndex={-1} autoComplete="off" />
      </div>

      {state.status === 'error' && state.message ? (
        <div
          role="alert"
          aria-live="polite"
          className="flex items-start gap-3 rounded-xl border border-border-strong bg-surface p-4 text-sm text-fg"
        >
          <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-fg-secondary" aria-hidden="true" />
          <span>{state.message}</span>
        </div>
      ) : null}

      <div>
        <span className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted">
          Inquiry Type
        </span>
        <div className="mt-2.5 flex flex-wrap gap-2" role="radiogroup" aria-label="Inquiry Type">
          {categories.map((cat) => {
            const active = selectedCategory === cat;
            return (
              <button
                key={cat}
                type="button"
                role="radio"
                aria-checked={active}
                onClick={() => setSelectedCategory(cat)}
                className={
                  active
                    ? 'inline-flex h-9 items-center rounded-full border border-inverse-bg bg-inverse-bg px-4 text-xs font-medium text-inverse-fg transition-all duration-200'
                    : 'inline-flex h-9 items-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg)] px-4 text-xs font-medium text-fg-secondary transition-all duration-200 hover:border-[var(--glass-border-hover)] hover:text-fg'
                }
              >
                {cat}
              </button>
            );
          })}
        </div>
      </div>

      <div className="grid gap-5 sm:grid-cols-2">
        <div>
          <label
            htmlFor="contact-name"
            className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted"
          >
            Name
          </label>
          <input
            id="contact-name"
            name="name"
            type="text"
            required
            maxLength={120}
            placeholder="Your full name"
            className={inputClassName}
          />
          {state.errors?.name?.[0] ? (
            <p className="mt-1.5 text-xs text-fg-secondary">{state.errors.name[0]}</p>
          ) : null}
        </div>

        <div>
          <label
            htmlFor="contact-email"
            className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted"
          >
            Email
          </label>
          <input
            id="contact-email"
            name="email"
            type="email"
            required
            maxLength={191}
            placeholder="you@example.com"
            className={inputClassName}
          />
          {state.errors?.email?.[0] ? (
            <p className="mt-1.5 text-xs text-fg-secondary">{state.errors.email[0]}</p>
          ) : null}
        </div>
      </div>

      <div>
        <label
          htmlFor="contact-subject"
          className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted"
        >
          Subject
        </label>
        <input
          id="contact-subject"
          name="subject"
          type="text"
          required
          maxLength={200}
          placeholder="Brief summary of your inquiry"
          className={inputClassName}
        />
        {state.errors?.subject?.[0] ? (
          <p className="mt-1.5 text-xs text-fg-secondary">{state.errors.subject[0]}</p>
        ) : null}
      </div>

      <div>
        <div className="flex items-center justify-between">
          <label
            htmlFor="contact-message"
            className="block font-mono text-[11px] font-medium uppercase tracking-[0.1em] text-fg-muted"
          >
            Message
          </label>
          <span className="font-mono text-[11px] text-fg-muted tabular-nums">
            {messageLength} / 5000
          </span>
        </div>
        <textarea
          id="contact-message"
          name="message"
          required
          minLength={10}
          maxLength={5000}
          rows={6}
          placeholder="Share context, timelines, or relevant links…"
          onChange={(e) => setMessageLength(e.target.value.length)}
          className="mt-2 w-full rounded-xl border border-[var(--glass-border)] bg-[var(--glass-bg)] p-3.5 text-sm leading-relaxed text-fg placeholder:text-fg-muted/70 backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)] focus:outline-none"
        />
        {state.errors?.message?.[0] ? (
          <p className="mt-1.5 text-xs text-fg-secondary">{state.errors.message[0]}</p>
        ) : null}
      </div>

      <div className="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <p className="text-xs text-fg-muted">
          Protected against spam. Your email is never shared.
        </p>
        <button
          type="submit"
          disabled={pending}
          className="kmd-btn-gradient inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full border px-7 text-sm font-medium disabled:opacity-50"
        >
          {pending ? (
            <>
              <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
              <span>Sending…</span>
            </>
          ) : (
            <>
              <span>Send Message</span>
              <ArrowRight className="h-4 w-4" aria-hidden="true" />
            </>
          )}
        </button>
      </div>
    </form>
  );
}
