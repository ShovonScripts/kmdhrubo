import Link from 'next/link';
import { ThemeToggle } from '@/components/theme/ThemeToggle';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  siteName: string;
  items: SiteDto['menus']['header'];
};

export function SiteHeader({ siteName, items }: Props) {
  return (
    <header className="border-b border-border">
      <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-6 px-5 py-5 md:px-8 xl:px-12">
        <Link
          href="/"
          className="font-serif text-xl font-medium tracking-tight text-fg"
        >
          {siteName}
        </Link>

        <nav aria-label="Primary" className="hidden items-center gap-6 md:flex">
          {items.map((item) =>
            item.external ? (
              <a
                key={`${item.label}-${item.url}`}
                href={item.url}
                target="_blank"
                rel="noopener noreferrer"
                className="text-sm text-fg-secondary transition-colors hover:text-fg"
              >
                {item.label}
              </a>
            ) : (
              <Link
                key={`${item.label}-${item.url}`}
                href={item.url}
                className="text-sm text-fg-secondary transition-colors hover:text-fg"
              >
                {item.label}
              </Link>
            ),
          )}
        </nav>

        <ThemeToggle />
      </div>
    </header>
  );
}
