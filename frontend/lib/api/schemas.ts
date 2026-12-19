import { z } from 'zod';

export const MediaVariantSchema = z.object({
  format: z.string(),
  width: z.number(),
  url: z.string(),
});

export const MediaSchema = z.object({
  id: z.string(),
  url: z.string(),
  alt: z.string().nullable().optional(),
  caption: z.string().nullable().optional(),
  credit: z.string().nullable().optional(),
  width: z.number().nullable().optional(),
  height: z.number().nullable().optional(),
  blur_data_url: z.string().nullable().optional(),
  variants: z.array(MediaVariantSchema).optional().default([]),
});

export type MediaDto = z.infer<typeof MediaSchema>;

export const CategoryRefSchema = z.object({
  id: z.number(),
  name: z.string(),
  slug: z.string(),
});

export const TagRefSchema = z.object({
  name: z.string(),
  slug: z.string(),
});

export const MenuItemSchema: z.ZodType<{
  label: string;
  url: string;
  external: boolean;
  new_tab: boolean;
  children: unknown[];
}> = z.object({
  label: z.string(),
  url: z.string(),
  external: z.boolean(),
  new_tab: z.boolean(),
  children: z.array(z.lazy(() => MenuItemSchema)).default([]),
});

export const SocialLinkSchema = z.object({
  platform: z.string(),
  label: z.string(),
  url: z.string(),
  is_academic: z.boolean(),
});

export const SiteSchema = z.object({
  name: z.string(),
  tagline: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  url: z.string(),
  timezone: z.string(),
  features: z.object({
    newsletter: z.boolean(),
    comments: z.boolean(),
    search: z.boolean(),
    analytics: z.boolean().optional().default(true),
  }),
  social_links: z.array(SocialLinkSchema),
  menus: z.object({
    header: z.array(MenuItemSchema),
    footer: z.array(MenuItemSchema),
    footer_legal: z.array(MenuItemSchema),
  }),
  defaults: z.object({
    seo: z.object({
      title_template: z.string(),
    }),
  }),
  contact: z.object({
    email_public: z.string().nullable().optional(),
    categories: z.array(z.string()).optional().default([]),
  }),
});

export type SiteDto = z.infer<typeof SiteSchema>;

export const PostSummarySchema = z.object({
  title: z.string(),
  subtitle: z.string().nullable().optional(),
  slug: z.string(),
  excerpt: z.string().nullable().optional(),
  published_at: z.string().nullable().optional(),
  reading_time_minutes: z.number(),
  is_featured: z.boolean(),
  featured_media: MediaSchema.nullable().optional(),
  categories: z.array(CategoryRefSchema).default([]),
  tags: z.array(TagRefSchema).default([]),
});

export type PostSummaryDto = z.infer<typeof PostSummarySchema>;

export const SeoSchema = z.object({
  title: z.string(),
  description: z.string().nullable().optional(),
  canonical_url: z.string().optional(),
  robots: z
    .object({
      index: z.boolean(),
      follow: z.boolean(),
    })
    .optional(),
  twitter: z
    .object({
      card: z.string(),
    })
    .optional(),
});

export const PostDetailSchema = PostSummarySchema.extend({
  updated_at: z.string().nullable().optional(),
  word_count: z.number(),
  show_toc: z.boolean(),
  featured_image_alt: z.string().nullable().optional(),
  featured_image_caption: z.string().nullable().optional(),
  featured_image_credit: z.string().nullable().optional(),
  content: z.record(z.string(), z.unknown()).nullable(),
  content_media: z.record(z.string(), MediaSchema).default({}),
  author: z.object({ name: z.string() }).nullable().optional(),
  seo: SeoSchema,
  related: z.array(PostSummarySchema).default([]),
  prev: z.object({ title: z.string(), slug: z.string() }).nullable().optional(),
  next: z.object({ title: z.string(), slug: z.string() }).nullable().optional(),
});

export type PostDetailDto = z.infer<typeof PostDetailSchema>;

export const HomeSectionSchema = z.object({
  id: z.number(),
  type: z.string(),
  eyebrow: z.string().nullable().optional(),
  title: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  config: z.record(z.string(), z.unknown()).default({}),
  items: z.array(PostSummarySchema).default([]),
  portrait: MediaSchema.nullable().optional(),
  designations: z.array(z.string()).optional().default([]),
});

export const HomeSchema = z.object({
  sections: z.array(HomeSectionSchema),
});

export const ProfileSchema = z.object({
  display_name: z.string(),
  headline: z.string().nullable().optional(),
  designations: z.array(z.string()).default([]),
  short_bio: z.string().nullable().optional(),
  bio: z.object({
    content: z.record(z.string(), z.unknown()).nullable().optional(),
    content_text: z.string().nullable().optional(),
    content_media: z.record(z.string(), MediaSchema).default({}),
  }),
  portrait: MediaSchema.nullable().optional(),
  location: z.string().nullable().optional(),
  public_email: z.string().nullable().optional(),
  research_interests: z.array(z.string()).default([]),
  expertise: z.array(z.string()).default([]),
  cv: z.object({ url: z.string(), size_bytes: z.number() }).nullable().optional(),
  social_links: z.array(SocialLinkSchema).default([]),
  education: z
    .array(
      z.object({
        id: z.number(),
        institution: z.string(),
        degree: z.string(),
        field_of_study: z.string().nullable().optional(),
        location: z.string().nullable().optional(),
        start_date: z.string().nullable().optional(),
        end_date: z.string().nullable().optional(),
        is_current: z.boolean(),
        description: z.string().nullable().optional(),
      }),
    )
    .default([]),
  experience: z
    .array(
      z.object({
        id: z.number(),
        organization: z.string(),
        role_title: z.string(),
        type: z.string(),
        location: z.string().nullable().optional(),
        start_date: z.string(),
        end_date: z.string().nullable().optional(),
        is_current: z.boolean(),
        description: z.string().nullable().optional(),
      }),
    )
    .default([]),
  timeline: z
    .array(
      z.object({
        date: z.string(),
        end_date: z.string().nullable().optional(),
        kind: z.string(),
        title: z.string(),
        subtitle: z.string(),
        description: z.string().nullable().optional(),
      }),
    )
    .default([]),
});

export const PageSchema = z.object({
  title: z.string(),
  slug: z.string(),
  template: z.string(),
  content: z.record(z.string(), z.unknown()).nullable().optional(),
  content_media: z.record(z.string(), MediaSchema).default({}),
  published_at: z.string().nullable().optional(),
  seo: SeoSchema,
});
