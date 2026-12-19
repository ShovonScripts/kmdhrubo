import type { Metadata, Viewport } from 'next';
import { Inter, JetBrains_Mono, Newsreader } from 'next/font/google';
import { ThemeProvider } from '@/components/theme/ThemeProvider';
import { ThemeToggle } from '@/components/theme/ThemeToggle';
import './globals.css';

const newsreader = Newsreader({
  variable: '--font-newsreader',
  subsets: ['latin'],
  display: 'swap',
});

const inter = Inter({
  variable: '--font-inter',
  subsets: ['latin'],
  display: 'swap',
});

const jetbrainsMono = JetBrains_Mono({
  variable: '--font-jetbrains-mono',
  subsets: ['latin'],
  display: 'swap',
});

export const metadata: Metadata = {
  title: {
    default: 'KM Dhrubo',
    template: '%s — KM Dhrubo',
  },
  description:
    'Journalist, researcher, writer, talk-show host and photographer.',
};

export const viewport: Viewport = {
  themeColor: [
    { media: '(prefers-color-scheme: light)', color: '#ffffff' },
    { media: '(prefers-color-scheme: dark)', color: '#0a0a0a' },
  ],
};

export default function RootLayout({ children }: LayoutProps<'/'>) {
  return (
    <html
      lang="en"
      suppressHydrationWarning
      className={`${newsreader.variable} ${inter.variable} ${jetbrainsMono.variable} h-full antialiased`}
    >
      <body className="min-h-full flex flex-col bg-bg text-fg">
        <ThemeProvider>
          <a
            href="#main-content"
            className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-inverse-bg focus:px-4 focus:py-2 focus:text-sm focus:text-inverse-fg"
          >
            Skip to content
          </a>
          <header className="border-b border-border">
            <div className="mx-auto flex max-w-[1200px] items-center justify-between px-5 py-5 md:px-8 xl:px-12">
              <span className="font-serif text-xl font-medium tracking-tight text-fg">
                KM Dhrubo
              </span>
              <ThemeToggle />
            </div>
          </header>
          <main id="main-content" className="flex-1">
            {children}
          </main>
          <footer className="border-t border-border">
            <div className="mx-auto flex max-w-[1200px] items-center justify-between px-5 py-8 text-xs text-fg-muted md:px-8 xl:px-12">
              <span>© {new Date().getFullYear()} KM Dhrubo</span>
              <span>Editorial Platform</span>
            </div>
          </footer>
        </ThemeProvider>
      </body>
    </html>
  );
}
