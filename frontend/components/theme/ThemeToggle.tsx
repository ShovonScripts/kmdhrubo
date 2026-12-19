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

  const current = mounted && theme ? (theme as (typeof CYCLE)[number]) : 'system';
  const next = CYCLE[(CYCLE.indexOf(current) + 1) % CYCLE.length] ?? 'system';

  const Icon = current === 'light' ? Sun : current === 'dark' ? Moon : Monitor;
  const label =
    current === 'light' ? 'Light' : current === 'dark' ? 'Dark' : 'System';

  return (
    <button
      type="button"
      onClick={() => setTheme(next)}
      aria-label={`Switch theme (current: ${label}, next: ${next})`}
      className="inline-flex h-11 min-w-11 items-center justify-center gap-2 border border-border-strong bg-transparent px-3 text-xs font-medium uppercase tracking-wider text-fg transition-colors hover:bg-surface-2"
    >
      <Icon className="h-4 w-4" strokeWidth={1.5} aria-hidden="true" />
      <span>{label}</span>
    </button>
  );
}
