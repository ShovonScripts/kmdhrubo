'use client';

import { Moon, Sun } from 'lucide-react';
import { useSyncExternalStore } from 'react';
import { useTheme } from '@/components/theme/ThemeProvider';

const emptySubscribe = () => () => {};

export function ThemeToggle() {
  const { theme, toggleTheme } = useTheme();
  const mounted = useSyncExternalStore(
    emptySubscribe,
    () => true,
    () => false,
  );

  const current = mounted ? theme : 'light';
  const isDark = current === 'dark';

  return (
    <button
      type="button"
      onClick={toggleTheme}
      aria-label={isDark ? 'Switch to light theme' : 'Switch to dark theme'}
      aria-pressed={isDark}
      className="kmd-btn-glass inline-flex h-9 items-center justify-center gap-1.5 rounded-full px-3 text-xs font-medium text-fg-secondary hover:text-fg"
    >
      <span className="relative flex h-3.5 w-3.5 items-center justify-center">
        <Sun
          className={`absolute h-3.5 w-3.5 transition-all duration-300 ease-[var(--ease-out)] ${
            isDark ? 'scale-50 rotate-90 opacity-0' : 'scale-100 rotate-0 opacity-100'
          }`}
          strokeWidth={1.5}
          aria-hidden="true"
        />
        <Moon
          className={`absolute h-3.5 w-3.5 transition-all duration-300 ease-[var(--ease-out)] ${
            isDark ? 'scale-100 rotate-0 opacity-100' : 'scale-50 -rotate-90 opacity-0'
          }`}
          strokeWidth={1.5}
          aria-hidden="true"
        />
      </span>
      <span>{isDark ? 'Dark' : 'Light'}</span>
    </button>
  );
}
