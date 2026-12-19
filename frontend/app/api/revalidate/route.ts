import { createHmac, timingSafeEqual } from 'node:crypto';
import { revalidatePath, revalidateTag } from 'next/cache';
import { NextResponse } from 'next/server';
import { getServerEnv } from '@/lib/env';

export async function POST(request: Request) {
  const signature = request.headers.get('x-revalidate-signature') ?? '';
  const bodyText = await request.text();

  const { REVALIDATE_SECRET } = getServerEnv();
  const expected = createHmac('sha256', REVALIDATE_SECRET).update(bodyText).digest('hex');

  const sigBuf = Buffer.from(signature);
  const expBuf = Buffer.from(expected);
  if (sigBuf.length !== expBuf.length || !timingSafeEqual(sigBuf, expBuf)) {
    return NextResponse.json({ error: 'Invalid signature' }, { status: 401 });
  }

  try {
    const parsed = JSON.parse(bodyText) as { tags?: unknown };
    const tags = Array.isArray(parsed.tags)
      ? parsed.tags.filter((t): t is string => typeof t === 'string' && t.length > 0)
      : [];

    for (const tag of tags) {
      revalidateTag(tag, { expire: 0 });
    }

    if (tags.includes('home')) {
      revalidatePath('/');
    }

    return NextResponse.json({ revalidated: tags });
  } catch {
    return NextResponse.json({ error: 'Invalid payload' }, { status: 400 });
  }
}
