'use server';

import { getServerEnv } from '@/lib/env';

export type NewsletterState = {
  status: 'idle' | 'success' | 'error';
  message?: string;
};

export async function subscribeNewsletter(
  _prevState: NewsletterState,
  formData: FormData,
): Promise<NewsletterState> {
  const { API_BASE_URL } = getServerEnv();
  const base = API_BASE_URL.replace(/\/$/, '');
  const email = String(formData.get('email') ?? '').trim();

  if (!email) {
    return { status: 'error', message: 'Please enter a valid email address.' };
  }

  try {
    const res = await fetch(`${base}/newsletter/subscribe`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        email,
        source: 'footer',
      }),
    });

    const json = (await res.json()) as {
      data?: { message?: string };
      error?: { message?: string };
    };

    if (!res.ok) {
      return {
        status: 'error',
        message: json.error?.message ?? 'Unable to subscribe right now.',
      };
    }

    return {
      status: 'success',
      message: json.data?.message ?? 'If that email is eligible, a confirmation link has been sent.',
    };
  } catch {
    return {
      status: 'error',
      message: 'Network error. Please try again later.',
    };
  }
}
