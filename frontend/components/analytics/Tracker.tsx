'use client';

import { usePathname } from 'next/navigation';
import { useEffect } from 'react';
import { publicEnv } from '@/lib/env';

type Props = {
  enabled?: boolean;
  respectDnt?: boolean;
};

export function Tracker({ enabled = true, respectDnt = true }: Props) {
  const pathname = usePathname();

  useEffect(() => {
    if (!enabled) {
      return;
    }

    const nav = navigator as Navigator & { globalPrivacyControl?: boolean };
    if (respectDnt && (nav.doNotTrack === '1' || nav.globalPrivacyControl === true)) {
      return;
    }

    const endpoint = `${publicEnv.NEXT_PUBLIC_API_URL.replace(/\/$/, '')}/collect`;
    const payload = JSON.stringify({
      type: 'pageview',
      path: pathname || '/',
      title: typeof document !== 'undefined' ? document.title : undefined,
      referrer: typeof document !== 'undefined' ? document.referrer : undefined,
    });

    if (typeof navigator.sendBeacon === 'function') {
      const blob = new Blob([payload], { type: 'application/json' });
      navigator.sendBeacon(endpoint, blob);
    } else {
      void fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: payload,
        keepalive: true,
      }).catch(() => {});
    }
  }, [enabled, pathname, respectDnt]);

  return null;
}
