'use client';

import { ArrowUp } from 'lucide-react';
import { usePathname } from 'next/navigation';
import { useEffect, useState } from 'react';

export function ScrollEffects() {
  const pathname = usePathname();
  const [progress, setProgress] = useState(0);
  const [showTop, setShowTop] = useState(false);

  useEffect(() => {
    let raf = 0;

    const revealVisible = () => {
      const threshold = window.innerHeight + 200;
      const targets = document.querySelectorAll<HTMLElement>('.kmd-reveal:not([data-revealed="true"])');
      for (const el of targets) {
        if (el.getBoundingClientRect().top <= threshold) {
          el.setAttribute('data-revealed', 'true');
        }
      }
    };

    const updateScroll = () => {
      raf = 0;
      const doc = document.documentElement;
      const scrollTop = window.scrollY || doc.scrollTop;
      const maxScroll = Math.max(doc.scrollHeight - window.innerHeight, 0);
      setProgress(maxScroll > 0 ? Math.min(1, Math.max(0, scrollTop / maxScroll)) : 0);
      setShowTop(scrollTop > 360);
      revealVisible();
    };

    const onScroll = () => {
      if (!raf) {
        raf = window.requestAnimationFrame(updateScroll);
      }
    };

    updateScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });

    return () => {
      if (raf) window.cancelAnimationFrame(raf);
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
    };
  }, [pathname]);

  useEffect(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealAll = () => {
      document.querySelectorAll<HTMLElement>('.kmd-reveal').forEach((el) => {
        el.setAttribute('data-revealed', 'true');
      });
    };

    if (reducedMotion || !('IntersectionObserver' in window)) {
      revealAll();
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) {
            entry.target.setAttribute('data-revealed', 'true');
            observer.unobserve(entry.target);
          }
        }
      },
      { threshold: 0, rootMargin: '200px 0px 200px 0px' },
    );

    const observeTargets = () => {
      const targets = document.querySelectorAll<HTMLElement>('.kmd-reveal:not([data-revealed="true"])');
      for (const el of targets) {
        const rect = el.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 200) {
          el.setAttribute('data-revealed', 'true');
        } else {
          observer.observe(el);
        }
      }
    };

    observeTargets();
    document.documentElement.classList.add('kmd-reveal-ready');

    const mainEl = document.getElementById('main-content');
    const mutObserver = mainEl
      ? new MutationObserver(() => observeTargets())
      : null;
    if (mainEl && mutObserver) {
      mutObserver.observe(mainEl, { childList: true, subtree: true });
    }

    return () => {
      observer.disconnect();
      mutObserver?.disconnect();
    };
  }, [pathname]);

  return (
    <>
      <div
        aria-hidden="true"
        className="pointer-events-none fixed inset-x-0 top-0 z-50 h-[2px] bg-transparent"
      >
        <div
          className="h-full origin-left bg-fg/85 transition-transform duration-75 ease-out"
          style={{ transform: `scaleX(${progress})` }}
        />
      </div>

      <button
        type="button"
        onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
        aria-label="Back to top"
        className={`kmd-btn-glass fixed right-5 bottom-5 z-40 inline-flex h-10 w-10 items-center justify-center rounded-full text-fg transition-[opacity,transform] duration-300 ease-[var(--ease-out)] md:right-8 md:bottom-8 ${
          showTop
            ? 'pointer-events-auto translate-y-0 opacity-100'
            : 'pointer-events-none translate-y-3 opacity-0'
        }`}
      >
        <ArrowUp className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
      </button>
    </>
  );
}
