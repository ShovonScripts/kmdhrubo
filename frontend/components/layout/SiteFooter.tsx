import Link from 'next/link';
import { NewsletterForm } from '@/components/forms/NewsletterForm';
import type { SiteDto } from '@/lib/api/schemas';

type Props = {
  siteName: string;
  tagline?: string | null;
  footerNote?: string | null;
  footerItems: SiteDto['menus']['footer'];
  legalItems: SiteDto['menus']['footer_legal'];
  newsletterEnabled?: boolean;
};

export function SiteFooter({
  siteName,
  tagline,
  footerNote,
  footerItems,
  legalItems,
  newsletterEnabled = true,
}: Props) {
  const summary =
    footerNote?.trim() ||
    tagline?.trim() ||
    'Independent journalism, academic research, essays, and documentary photography.';

  return (
    <footer className="mt-20 border-t border-[var(--glass-border)] bg-[var(--glass-bg)] backdrop-blur-lg">
      <div className="mx-auto max-w-[1200px] px-5 py-12 md:px-8 xl:px-12">
        <div className="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
          <div className="max-w-xs">
            <Link
              href="/"
              className="font-serif text-lg font-medium text-fg transition-opacity duration-150 hover:opacity-75"
            >
              {siteName}
            </Link>
            <p className="mt-2 text-xs leading-relaxed text-fg-muted">
              {summary}
            </p>
          </div>

          <div className="flex flex-col gap-6 md:items-end">
            {newsletterEnabled ? <NewsletterForm /> : null}
            <div className="flex flex-wrap gap-x-8 gap-y-3 text-xs text-fg-secondary">
              {footerItems.map((item) => (
                <Link
                  key={`${item.label}-${item.url}`}
                  href={item.url}
                  className="relative py-0.5 transition-colors duration-200 hover:text-fg after:absolute after:bottom-0 after:left-0 after:h-px after:w-full after:origin-left after:scale-x-0 after:bg-fg after:transition-transform after:duration-200 hover:after:scale-x-100"
                >
                  {item.label}
                </Link>
              ))}
            </div>
          </div>
        </div>

        <div className="mt-10 flex flex-col gap-4 border-t border-[var(--glass-border)] pt-6 text-xs text-fg-muted sm:flex-row sm:items-center sm:justify-between">
          <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span>© {new Date().getFullYear()} {siteName}. All rights reserved.</span>
            <span aria-hidden="true">·</span>
            <span>
              Crafted by{' '}
              <a
                href="https://prodo.top/"
                target="_blank"
                rel="noopener noreferrer"
                className="text-fg underline decoration-1 underline-offset-3 transition-opacity hover:opacity-75"
              >
                Prodo
              </a>{' '}
              with{' '}
              <a
                href="https://www.facebook.com/shovon.5271"
                target="_blank"
                rel="noopener noreferrer"
                className="text-fg underline decoration-1 underline-offset-3 transition-opacity hover:opacity-75"
              >
                Shovon
              </a>
            </span>
          </div>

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
