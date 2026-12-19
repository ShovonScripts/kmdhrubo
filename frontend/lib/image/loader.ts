import type { ImageLoaderProps } from 'next/image';

/**
 * Custom image loader that passes through pre-generated backend variants
 * without using Next.js server-side image optimization (saves VPS CPU).
 */
export default function imageLoader({ src, width }: ImageLoaderProps): string {
  if (src.startsWith('data:') || src.startsWith('blob:')) {
    return src;
  }

  try {
    const url = new URL(src, 'http://localhost');
    url.searchParams.set('w', String(width));
    if (src.startsWith('http://') || src.startsWith('https://')) {
      return url.toString();
    }
    return `${url.pathname}${url.search}`;
  } catch {
    return src;
  }
}
