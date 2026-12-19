'use server';

import { getServerEnv } from '@/lib/env';

export type ContactFormState = {
  status: 'idle' | 'success' | 'error';
  message?: string;
  errors?: Record<string, string[]>;
};

export async function submitContact(
  _prevState: ContactFormState,
  formData: FormData,
): Promise<ContactFormState> {
  const { API_BASE_URL } = getServerEnv();
  const base = API_BASE_URL.replace(/\/$/, '');

  const payload = {
    name: String(formData.get('name') ?? ''),
    email: String(formData.get('email') ?? ''),
    category: String(formData.get('category') ?? 'General Inquiry'),
    subject: String(formData.get('subject') ?? ''),
    message: String(formData.get('message') ?? ''),
    website: String(formData.get('website') ?? ''),
    _form_started_at: Number(formData.get('_form_started_at') ?? 0),
    source_path: '/contact',
  };

  try {
    const res = await fetch(`${base}/contact`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(payload),
    });

    const json = (await res.json()) as {
      data?: { message?: string };
      error?: { message?: string; details?: Record<string, string[]> };
    };

    if (!res.ok) {
      return {
        status: 'error',
        message: json.error?.message ?? 'Unable to send message.',
        errors: json.error?.details,
      };
    }

    return {
      status: 'success',
      message: json.data?.message ?? "Message sent. Thank you — I'll reply soon.",
    };
  } catch {
    return {
      status: 'error',
      message: 'Network error. Please try again later.',
    };
  }
}
