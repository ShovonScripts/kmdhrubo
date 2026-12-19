'use client';

import { Monitor, Moon, Sun } from 'lucide-react';
import { useSyncExternalStore } from 'react';
import { useTheme } from '@/components/theme/ThemeProvider';

const CYCLE = ['system', 'light', 'dark'] as const;
const emptySubscribe = () => () => {};

export function ThemeToggle() {
  const { theme, setTheme } = useTheme();
  const mounted = useSyncExternalStore(
    emptySubscribe,
    () => true,
    () => false,
  );

  const current = mounted && theme ? theme : 'system';
  const next = CYCLE[(CYCLE.indexOf(current) + 1) % CYCLE.length] ?? 'system';

  const Icon = current === 'light' ? Sun : current === 'dark' ? Moon : Monitor;
  const label =
    current === 'light' ? 'Light' : current === 'dark' ? 'Dark' : 'Auto';

  return (
    <button
      type="button"
      onClick={() => setTheme(next)}
      aria-label={`Switch theme (current: ${label}, next: ${next})`}
      className="inline-flex h-9 items-center justify-center gap-1.5 rounded-[4px] border border-border bg-surface px-3 text-xs font-medium text-fg-secondary transition-[background-color,border-color,color,transform] duration-150 ease-out hover:border-border-strong hover:bg-surface-2 hover:text-fg active:scale-[0.97]"
    >
      <Icon className="h-3.5 w-3.5" strokeWidth={1.5} aria-hidden="true" />
      <span>{label}</span>
    </button>
  );
}
