import Link from 'next/link';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  siteName: string;
  footerItems: SiteDto['menus']['footer'];
  legalItems: SiteDto['menus']['footer_legal'];
};

export function SiteFooter({ siteName, footerItems, legalItems }: Props) {
  return (
    <footer className="border-t border-border">
      <div className="mx-auto flex max-w-[1200px] flex-col gap-6 px-5 py-10 text-xs text-fg-muted md:flex-row md:items-center md:justify-between md:px-8 xl:px-12">
        <div>
          <span>© {new Date().getFullYear()} {siteName}</span>
        </div>

        <div className="flex flex-wrap items-center gap-5">
          {footerItems.map((item) => (
            <Link
              key={`${item.label}-${item.url}`}
              href={item.url}
              className="hover:text-fg"
            >
              {item.label}
            </Link>
          ))}
        </div>

        <div className="flex flex-wrap items-center gap-4">
          {legalItems.map((item) => (
            <Link
              key={`${item.label}-${item.url}`}
              href={item.url}
              className="hover:text-fg"
            >
              {item.label}
            </Link>
          ))}
        </div>
      </div>
    </footer>
  );
}
