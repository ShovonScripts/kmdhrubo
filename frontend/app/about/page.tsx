import type { Metadata } from 'next';
import { BannerSlot } from '@/components/common/BannerSlot';
import { ResponsiveImage } from '@/components/media/ResponsiveImage';
import { RichTextRenderer } from '@/components/renderer/RichTextRenderer';
import { JsonLd } from '@/components/seo/JsonLd';
import { getBanner } from '@/lib/api/banners';
import { apiGet } from '@/lib/api/client';
import { ProfileSchema } from '@/lib/api/schemas';
import { publicEnv } from '@/lib/env';

export const dynamic = 'force-dynamic';

export const metadata: Metadata = {
  title: 'About',
  description: 'Biography, education, experience, and timeline of KM Dhrubo.',
};

export default async function AboutPage() {
  const [profile, banner] = await Promise.all([
    apiGet('/profile', {
      schema: ProfileSchema,
      tags: ['profile'],
      revalidate: 86400,
    }),
    getBanner('page_about'),
  ]);

  const siteUrl = publicEnv.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');
  const personJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Person',
    name: profile.display_name,
    url: `${siteUrl}/about`,
    description: profile.short_bio ?? undefined,
    jobTitle: profile.designations,
    sameAs: profile.social_links.map((s) => s.url),
  };

  return (
    <article className="mx-auto max-w-[1200px] px-5 py-16 md:px-8 md:py-24 xl:px-12">
      <JsonLd data={personJsonLd} />
      <BannerSlot banner={banner} variant="page-header" />

      <div className="grid grid-cols-1 gap-12 lg:grid-cols-12">
        <div className="lg:col-span-8">
          <h1 className="font-serif text-4xl font-medium leading-[1.08] tracking-[-0.02em] text-fg md:text-5xl">
            {profile.display_name}
          </h1>
          {profile.headline ? (
            <p className="mt-4 font-serif text-xl leading-[1.5] text-fg-secondary">
              {profile.headline}
            </p>
          ) : null}

          {profile.designations.length > 0 ? (
            <div className="mt-5 flex flex-wrap gap-2">
              {profile.designations.map((role) => (
                <span
                  key={role}
                  className="kmd-glass-pill rounded-full px-3.5 py-1 text-xs font-medium text-fg-secondary"
                >
                  {role}
                </span>
              ))}
            </div>
          ) : null}

          <div className="mt-8">
            {profile.bio.content ? (
              <RichTextRenderer
                content={profile.bio.content}
                mediaMap={profile.bio.content_media}
              />
            ) : profile.bio.content_text ? (
              <p className="prose-editorial whitespace-pre-line">{profile.bio.content_text}</p>
            ) : profile.short_bio ? (
              <p className="prose-editorial">{profile.short_bio}</p>
            ) : null}
          </div>
        </div>

        <aside className="space-y-8 lg:col-span-4">
          {profile.portrait ? (
            <div className="border border-border">
              <ResponsiveImage
                media={profile.portrait}
                alt={profile.display_name}
                priority
              />
            </div>
          ) : null}

          {profile.cv ? (
            <a
              href={profile.cv.url}
              target="_blank"
              rel="noopener noreferrer"
              className="kmd-btn-gradient inline-flex h-11 w-full items-center justify-center rounded-full border px-5 text-sm font-medium"
            >
              Download CV (PDF)
            </a>
          ) : null}

          {profile.social_links.length > 0 ? (
            <div className="kmd-glass kmd-reveal rounded-xl p-5">
              <h2 className="text-xs font-medium text-fg-muted">
                Profiles & Links
              </h2>
              <ul className="mt-3 space-y-2.5 text-sm">
                {profile.social_links.map((link) => (
                  <li key={`${link.platform}-${link.url}`}>
                    <a
                      href={link.url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="text-accent underline decoration-1 underline-offset-3 transition-colors hover:text-accent-hover hover:decoration-2"
                    >
                      {link.label} ↗
                    </a>
                  </li>
                ))}
              </ul>
            </div>
          ) : null}
        </aside>
      </div>

      {profile.experience.length > 0 ? (
        <section className="mt-20 border-t border-border pt-12">
          <h2 className="font-serif text-3xl font-medium">Experience</h2>
          <div className="mt-8 divide-y divide-border">
            {profile.experience.map((exp) => (
              <div key={exp.id} className="grid grid-cols-1 gap-2 py-5 md:grid-cols-12">
                <div className="text-xs tabular-nums text-fg-muted md:col-span-3">
                  {exp.start_date} — {exp.is_current ? 'Present' : (exp.end_date ?? '')}
                </div>
                <div className="md:col-span-9">
                  <h3 className="font-serif text-xl font-medium">{exp.role_title}</h3>
                  <p className="text-sm text-fg-secondary">{exp.organization}</p>
                  {exp.description ? (
                    <p className="mt-2 text-sm text-fg-secondary">{exp.description}</p>
                  ) : null}
                </div>
              </div>
            ))}
          </div>
        </section>
      ) : null}

      {profile.education.length > 0 ? (
        <section className="mt-16 border-t border-border pt-12">
          <h2 className="font-serif text-3xl font-medium">Education</h2>
          <div className="mt-8 divide-y divide-border">
            {profile.education.map((edu) => (
              <div key={edu.id} className="grid grid-cols-1 gap-2 py-5 md:grid-cols-12">
                <div className="text-xs tabular-nums text-fg-muted md:col-span-3">
                  {edu.start_date ?? ''} — {edu.is_current ? 'Present' : (edu.end_date ?? '')}
                </div>
                <div className="md:col-span-9">
                  <h3 className="font-serif text-xl font-medium">{edu.degree}</h3>
                  <p className="text-sm text-fg-secondary">{edu.institution}</p>
                  {edu.description ? (
                    <p className="mt-2 text-sm text-fg-secondary">{edu.description}</p>
                  ) : null}
                </div>
              </div>
            ))}
          </div>
        </section>
      ) : null}
    </article>
  );
}
