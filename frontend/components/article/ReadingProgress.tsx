'use client';

import { useEffect, useState } from 'react';

export function ReadingProgress() {
  const [pct, setPct] = useState(0);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const onScroll = () => {
      const doc = document.documentElement;
      const total = doc.scrollHeight - doc.clientHeight;
      if (total <= 0) {
        setPct(0);
        setVisible(false);
        return;
      }
      const nextPct = Math.min(100, Math.max(0, Math.round((window.scrollY / total) * 100)));
      setPct(nextPct);
      setVisible(window.scrollY > 120);
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  return (
    <div
      aria-hidden="true"
      className={`kmd-glass-pill pointer-events-none fixed bottom-5 left-5 z-40 rounded-full px-3 py-1.5 text-[11px] font-medium tabular-nums text-fg-secondary transition-[opacity,transform] duration-300 ease-[var(--ease-out)] md:bottom-8 md:left-8 ${
        visible ? 'translate-y-0 opacity-100' : 'translate-y-3 opacity-0'
      }`}
    >
      {pct}% read
    </div>
  );
}
