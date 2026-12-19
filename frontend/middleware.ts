import { NextResponse, type NextRequest } from 'next/server';

type RedirectRule = {
  from_path: string;
  to_url: string;
  status_code: number;
};

let cachedRedirects: RedirectRule[] = [];
let cacheExpiresAt = 0;

async function getRedirects(): Promise<RedirectRule[]> {
  if (Date.now() < cacheExpiresAt) {
    return cachedRedirects;
  }

  const apiBase = (process.env.API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '');
  try {
    const res = await fetch(`${apiBase}/redirects`, {
      headers: { Accept: 'application/json' },
      next: { tags: ['redirects'], revalidate: 300 },
    });
    if (res.ok) {
      const json = (await res.json()) as { data?: RedirectRule[] };
      cachedRedirects = Array.isArray(json.data) ? json.data : [];
      cacheExpiresAt = Date.now() + 5 * 60 * 1000;
    }
  } catch {
    cacheExpiresAt = Date.now() + 30 * 1000;
  }

  return cachedRedirects;
}

export async function middleware(request: NextRequest) {
  const { pathname } = request.nextUrl;
  if (
    pathname.startsWith('/_next') ||
    pathname.startsWith('/api') ||
    pathname.includes('.')
  ) {
    return NextResponse.next();
  }

  const redirects = await getRedirects();
  const match = redirects.find(
    (r) => r.from_path.toLowerCase() === pathname.toLowerCase(),
  );

  if (!match) {
    return NextResponse.next();
  }

  if (match.status_code === 410) {
    return new NextResponse('Gone', { status: 410 });
  }

  const target = match.to_url.startsWith('http')
    ? match.to_url
    : new URL(match.to_url, request.url);

  return NextResponse.redirect(target, match.status_code);
}

export const config = {
  matcher: ['/((?!_next/static|_next/image|favicon.ico).*)'],
};
