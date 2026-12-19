import Link from 'next/link';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  siteName: string;
  footerItems: SiteDto['menus']['footer'];
  legalItems: SiteDto['menus']['footer_legal'];
};

export function SiteFooter({ siteName, footerItems, legalItems }: Props) {
  return (
    <footer className="mt-20 border-t border-border bg-surface/40 backdrop-blur-xs">
      <div className="mx-auto max-w-[1200px] px-5 py-12 md:px-8 xl:px-12">
        <div className="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
          <div className="max-w-xs">
            <Link href="/" className="font-serif text-lg font-medium text-fg">
              {siteName}
            </Link>
            <p className="mt-2 text-xs leading-relaxed text-fg-muted">
              Independent journalism, academic research, essays, and documentary photography.
            </p>
          </div>

          <div className="flex flex-wrap gap-x-8 gap-y-3 text-xs text-fg-secondary">
            {footerItems.map((item) => (
              <Link
                key={`${item.label}-${item.url}`}
                href={item.url}
                className="transition-colors duration-150 hover:text-fg"
              >
                {item.label}
              </Link>
            ))}
          </div>
        </div>

        <div className="mt-10 flex flex-col gap-4 border-t border-border pt-6 text-xs text-fg-muted sm:flex-row sm:items-center sm:justify-between">
          <span>© {new Date().getFullYear()} {siteName}. All rights reserved.</span>
          <div className="flex flex-wrap items-center gap-5">
            {legalItems.map((item) => (
              <Link
                key={`${item.label}-${item.url}`}
                href={item.url}
                className="transition-colors duration-150 hover:text-fg"
              >
                {item.label}
              </Link>
            ))}
          </div>
        </div>
      </div>
    </footer>
  );
}
