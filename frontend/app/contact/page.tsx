import type { Metadata } from 'next';
import { ArrowUpRight, Clock, Mail } from 'lucide-react';
import { z } from 'zod';
import { BannerSlot } from '@/components/common/BannerSlot';
import { ContactForm } from '@/components/forms/ContactForm';
import { getBanner } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'Contact',
  description: 'Get in touch with KM Dhrubo for editorial, speaking, or research inquiries.',
};

const ContactOptionsSchema = z.object({
  categories: z.array(z.string()).default(['General Inquiry', 'Editorial / Pitch']),
  public_email: z.string().nullable().optional(),
});

export default async function ContactPage() {
  let categories = ['General Inquiry', 'Editorial / Pitch', 'Speaking / Media', 'Academic / Research'];
  let publicEmail: string | null | undefined = null;

  const banner = await getBanner('page_contact');

  try {
    const opts = await apiGet('/contact/options', {
      schema: ContactOptionsSchema,
      tags: ['settings'],
      revalidate: 3600,
    });
    categories = opts.categories;
    publicEmail = opts.public_email;
  } catch {
    // fallback defaults
  }

  return (
    <section className="mx-auto max-w-[1080px] px-5 py-16 md:px-8 md:py-24">
      <BannerSlot banner={banner} variant="page-header" />
      <div className="grid gap-12 lg:grid-cols-12 lg:gap-14">
        {/* Left column: editorial context & direct channels */}
        <div className="lg:col-span-5">
          <div className="kmd-stagger-1 inline-flex items-center gap-2 font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-fg-muted">
            <span className="h-1.5 w-1.5 rounded-full bg-fg" aria-hidden="true" />
            <span>Correspondence</span>
          </div>

          <h1 className="kmd-stagger-2 mt-4 font-serif text-4xl font-medium tracking-[-0.025em] text-fg md:text-5xl">
            Get in touch
          </h1>

          <p className="kmd-stagger-2 mt-5 text-base leading-relaxed text-fg-secondary">
            For editorial pitches, investigative collaborations, speaking invitations, or academic research inquiries, please use the form or reach out directly.
          </p>

          <div className="kmd-stagger-3 mt-8 space-y-4">
            {publicEmail ? (
              <a
                href={`mailto:${publicEmail}`}
                className="kmd-glass group flex items-center justify-between rounded-2xl p-4 transition-all duration-200 hover:-translate-y-0.5"
              >
                <div className="flex items-center gap-3.5">
                  <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] text-fg">
                    <Mail className="h-4 w-4" aria-hidden="true" />
                  </span>
                  <div>
                    <p className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted">
                      Direct Email
                    </p>
                    <p className="mt-0.5 text-sm font-medium text-fg">{publicEmail}</p>
                  </div>
                </div>
                <ArrowUpRight
                  className="h-4 w-4 text-fg-muted transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-fg"
                  aria-hidden="true"
                />
              </a>
            ) : null}

            <div className="kmd-glass rounded-2xl p-4">
              <div className="flex items-start gap-3.5">
                <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[var(--glass-border)] bg-[var(--glass-bg-strong)] text-fg">
                  <Clock className="h-4 w-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted">
                    Response Time
                  </p>
                  <p className="mt-0.5 text-sm text-fg-secondary">
                    Typically replies within 2–3 business days.
                  </p>
                </div>
              </div>
            </div>

            <div className="border-t border-border pt-5">
              <p className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted">
                Topics Welcomed
              </p>
              <div className="mt-3 flex flex-wrap gap-2">
                {categories.map((cat) => (
                  <span
                    key={cat}
                    className="inline-flex items-center rounded-full border border-border bg-surface px-3 py-1 text-xs text-fg-secondary"
                  >
                    {cat}
                  </span>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Right column: correspondence form */}
        <div className="lg:col-span-7">
          <div className="kmd-glass kmd-stagger-3 rounded-2xl p-6 sm:p-8 md:p-10">
            <div className="mb-6 flex items-center justify-between border-b border-[var(--glass-border)] pb-4">
              <h2 className="font-serif text-xl font-medium tracking-[-0.01em] text-fg">
                Send a message
              </h2>
              <span className="font-mono text-[11px] uppercase tracking-[0.08em] text-fg-muted">
                All fields required
              </span>
            </div>

            <ContactForm categories={categories} />
          </div>
        </div>
      </div>
    </section>
  );
}
