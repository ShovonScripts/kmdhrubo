import { notFound } from 'next/navigation';
import { z } from 'zod';
import { getServerEnv } from '@/lib/env';

type ApiGetOptions<T> = {
  schema: z.ZodType<T>;
  tags: string[];
  revalidate?: number;
  params?: Record<string, string | number | undefined>;
};

export async function apiGet<T>(path: string, opts: ApiGetOptions<T>): Promise<T> {
  const { API_BASE_URL } = getServerEnv();
  const base = API_BASE_URL.replace(/\/$/, '');
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const url = new URL(`${base}${cleanPath}`);

  if (opts.params) {
    for (const [key, val] of Object.entries(opts.params)) {
      if (val !== undefined && val !== '') {
        url.searchParams.set(key, String(val));
      }
    }
  }

  const isDev = process.env.NODE_ENV === 'development';
  const cacheInit: RequestInit = isDev
    ? { cache: 'no-store' }
    : {
        next: {
          tags: opts.tags,
          revalidate: opts.revalidate ?? 3600,
        },
      };

  let lastError: unknown;
  for (let attempt = 0; attempt < 2; attempt++) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 5000);

    try {
      const response = await fetch(url.toString(), {
        headers: {
          Accept: 'application/json',
          'User-Agent': 'kmdhrubo-web',
        },
        ...cacheInit,
        signal: controller.signal,
      });

      clearTimeout(timer);

      if (response.status === 404) {
        notFound();
      }

      if (!response.ok) {
        throw new Error(`API ${cleanPath} failed with status ${response.status}`);
      }

      const json = (await response.json()) as { data: unknown };
      return opts.schema.parse(json.data);
    } catch (error) {
      clearTimeout(timer);
      const digest = (error as { digest?: unknown } | null)?.digest;
      if (
        (typeof digest === 'string' && digest.startsWith('NEXT_HTTP_ERROR_FALLBACK')) ||
        error instanceof z.ZodError
      ) {
        throw error;
      }
      lastError = error;
    }
  }

  throw lastError;
}

export async function apiGetPaginated<T>(
  path: string,
  itemSchema: z.ZodType<T>,
  opts: Omit<ApiGetOptions<T>, 'schema'>,
): Promise<{
  data: T[];
  meta: { current_page: number; last_page: number; total: number; per_page: number };
}> {
  const { API_BASE_URL } = getServerEnv();
  const base = API_BASE_URL.replace(/\/$/, '');
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const url = new URL(`${base}${cleanPath}`);

  if (opts.params) {
    for (const [key, val] of Object.entries(opts.params)) {
      if (val !== undefined && val !== '') {
        url.searchParams.set(key, String(val));
      }
    }
  }

  const isDev = process.env.NODE_ENV === 'development';
  const response = await fetch(url.toString(), {
    headers: { Accept: 'application/json', 'User-Agent': 'kmdhrubo-web' },
    ...(isDev
      ? { cache: 'no-store' as const }
      : { next: { tags: opts.tags, revalidate: opts.revalidate ?? 300 } }),
  });

  if (response.status === 404) {
    notFound();
  }
  if (!response.ok) {
    throw new Error(`API ${cleanPath} failed with status ${response.status}`);
  }

  const raw = (await response.json()) as {
    data: unknown;
    meta: { current_page: number; last_page: number; total: number; per_page: number };
  };

  return {
    data: z.array(itemSchema).parse(raw.data),
    meta: raw.meta,
  };
}
