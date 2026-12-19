'use client';

import { useActionState, useState } from 'react';
import { submitContact, type ContactFormState } from '@/app/contact/actions';

type Props = {
  categories: string[];
};

const initialState: ContactFormState = { status: 'idle' };

export function ContactForm({ categories }: Props) {
  const [state, formAction, pending] = useActionState(submitContact, initialState);
  const [startedAt] = useState(() => Math.floor(Date.now() / 1000));

  if (state.status === 'success') {
    return (
      <div
        role="status"
        className="kmd-glass kmd-enter rounded-xl p-6 font-serif text-lg text-fg"
      >
        {state.message}
      </div>
    );
  }

  return (
    <form action={formAction} className="space-y-6">
      <input type="hidden" name="_form_started_at" value={startedAt} />

      {/* Honeypot */}
      <div className="hidden" aria-hidden="true">
        <label htmlFor="website">Website</label>
        <input id="website" name="website" type="text" tabIndex={-1} autoComplete="off" />
      </div>

      {state.status === 'error' && state.message ? (
        <div
          role="alert"
          aria-live="polite"
          className="border border-border-strong bg-surface p-4 text-sm text-fg"
        >
          {state.message}
        </div>
      ) : null}

      <div>
        <label htmlFor="contact-name" className="block text-xs font-medium uppercase tracking-wider text-fg-muted">
          Name
        </label>
        <input
          id="contact-name"
          name="name"
          type="text"
          required
          maxLength={120}
          className="mt-2 h-12 w-full rounded-lg border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        />
      </div>

      <div>
        <label htmlFor="contact-email" className="block text-xs font-medium uppercase tracking-wider text-fg-muted">
          Email
        </label>
        <input
          id="contact-email"
          name="email"
          type="email"
          required
          maxLength={191}
          className="mt-2 h-12 w-full rounded-lg border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        />
      </div>

      <div>
        <label htmlFor="contact-category" className="block text-xs font-medium uppercase tracking-wider text-fg-muted">
          Inquiry Type
        </label>
        <select
          id="contact-category"
          name="category"
          className="mt-2 h-12 w-full rounded-lg border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        >
          {categories.map((cat) => (
            <option key={cat} value={cat}>
              {cat}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label htmlFor="contact-subject" className="block text-xs font-medium uppercase tracking-wider text-fg-muted">
          Subject
        </label>
        <input
          id="contact-subject"
          name="subject"
          type="text"
          required
          maxLength={200}
          className="mt-2 h-12 w-full rounded-lg border border-[var(--glass-border)] bg-[var(--glass-bg)] px-3.5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        />
      </div>

      <div>
        <label htmlFor="contact-message" className="block text-xs font-medium uppercase tracking-wider text-fg-muted">
          Message
        </label>
        <textarea
          id="contact-message"
          name="message"
          required
          minLength={10}
          maxLength={5000}
          rows={6}
          className="mt-2 w-full rounded-lg border border-[var(--glass-border)] bg-[var(--glass-bg)] p-3.5 text-sm text-fg backdrop-blur-md transition-[border-color,background-color,box-shadow] duration-200 focus:border-[var(--glass-border-hover)] focus:bg-[var(--glass-bg-strong)]"
        />
      </div>

      <button
        type="submit"
        disabled={pending}
        className="kmd-btn-gradient inline-flex h-11 items-center rounded-full border px-7 text-sm font-medium disabled:opacity-50"
      >
        {pending ? 'Sending…' : 'Send Message'}
      </button>
    </form>
  );
}
