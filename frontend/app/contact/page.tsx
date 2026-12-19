import type { Metadata } from 'next';
import { z } from 'zod';
import { ContactForm } from '@/components/forms/ContactForm';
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
    <section className="mx-auto max-w-[760px] px-5 py-16 md:px-8 md:py-24">
      <p className="text-xs font-medium uppercase tracking-[0.06em] text-fg-muted">
        Correspondence
      </p>
      <h1 className="mt-3 font-serif text-4xl font-medium tracking-[-0.02em] md:text-5xl">
        Contact
      </h1>
      {publicEmail ? (
        <p className="mt-4 text-sm text-fg-secondary">
          Direct email:{' '}
          <a href={`mailto:${publicEmail}`} className="underline">
            {publicEmail}
          </a>
        </p>
      ) : null}

      <div className="mt-10">
        <ContactForm categories={categories} />
      </div>
    </section>
  );
}
