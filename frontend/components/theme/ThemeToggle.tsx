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
      className="inline-flex h-9 items-center justify-center gap-1.5 rounded-[4px] border border-border bg-surface px-3 text-xs font-medium text-fg-secondary transition-[background-color,border-color,color,transform] duration-150 ease-out hover:border-border-strong hover:bg-surface-2 hover:text-fg active:scale-[0.97]"
    >
      {isDark ? (
        <Moon className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
      ) : (
        <Sun className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
      )}
      <span>{isDark ? 'Dark' : 'Light'}</span>
    </button>
  );
}
