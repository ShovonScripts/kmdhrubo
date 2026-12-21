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
  locale: z.string().optional().default('en'),
  footer_note: z.string().nullable().optional(),
  logo: MediaSchema.nullable().optional(),
  favicon: MediaSchema.nullable().optional(),
  default_og_image: MediaSchema.nullable().optional(),
  features: z.object({
    newsletter: z.boolean(),
    comments: z.boolean(),
    search: z.boolean(),
    analytics: z.boolean().optional().default(true),
  }),
  analytics: z
    .object({
      respect_dnt: z.boolean().optional().default(true),
    })
    .optional(),
  social_links: z.array(SocialLinkSchema),
  menus: z.object({
    header: z.array(MenuItemSchema),
    footer: z.array(MenuItemSchema),
    footer_legal: z.array(MenuItemSchema),
  }),
  defaults: z.object({
    seo: z.object({
      title_template: z.string(),
      robots_index: z.boolean().optional().default(true),
      twitter_handle: z.string().optional().default(''),
    }),
  }),
  contact: z.object({
    email_public: z.string().nullable().optional(),
    location: z.string().nullable().optional(),
    categories: z.array(z.string()).optional().default([]),
  }),
  announcement: z
    .object({
      enabled: z.boolean().default(false),
      image: MediaSchema.nullable().optional(),
      link_url: z.string().nullable().optional(),
      open_in_new_tab: z.boolean().optional().default(true),
      alt_text: z.string().nullable().optional(),
      version: z.string().optional().default('1'),
    })
    .optional(),
  banners: z
    .record(
      z.string(),
      z.object({
        enabled: z.boolean().default(false),
        image: MediaSchema.nullable().optional(),
        eyebrow: z.string().nullable().optional(),
        title: z.string().nullable().optional(),
        subtitle: z.string().nullable().optional(),
        cta_label: z.string().nullable().optional(),
        link_url: z.string().nullable().optional(),
        alt_text: z.string().nullable().optional(),
        open_in_new_tab: z.boolean().optional().default(false),
        overlay: z.enum(['none', 'light', 'medium', 'strong']).optional().default('medium'),
      }),
    )
    .optional()
    .default({}),
});

export type BannerSlotDto = SiteDto['banners'][string];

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

const ContentMediaMapSchema = z
  .union([
    z.record(z.string(), MediaSchema),
    z.array(z.unknown()).transform(() => ({}) as Record<string, MediaDto>),
  ])
  .default({});

export const PostDetailSchema = PostSummarySchema.extend({
  updated_at: z.string().nullable().optional(),
  word_count: z.number(),
  show_toc: z.boolean(),
  featured_image_alt: z.string().nullable().optional(),
  featured_image_caption: z.string().nullable().optional(),
  featured_image_credit: z.string().nullable().optional(),
  content: z.record(z.string(), z.unknown()).nullable(),
  content_media: ContentMediaMapSchema,
  author: z.object({ name: z.string() }).nullable().optional(),
  seo: SeoSchema,
  related: z.array(PostSummarySchema).default([]),
  prev: z.object({ title: z.string(), slug: z.string() }).nullable().optional(),
  next: z.object({ title: z.string(), slug: z.string() }).nullable().optional(),
});

export type PostDetailDto = z.infer<typeof PostDetailSchema>;

export const HomeStatsSchema = z.object({
  posts: z.number().default(0),
  publications: z.number().default(0),
  talk_shows: z.number().default(0),
  research: z.number().default(0),
  photos: z.number().default(0),
  achievements: z.number().default(0),
});

export type HomeStatsDto = z.infer<typeof HomeStatsSchema>;

export const HeroSlideSchema = z.object({
  image: MediaSchema,
  eyebrow: z.string().nullable().optional(),
  meta: z.string().nullable().optional(),
  headline: z.string().nullable().optional(),
  subtitle: z.string().nullable().optional(),
  text_style: z
    .enum(['editorial-serif', 'bold-poster', 'glass-card', 'minimal-corner'])
    .optional()
    .default('editorial-serif'),
  text_align: z.enum(['left', 'center', 'right']).optional().default('left'),
  overlay: z.enum(['none', 'light', 'balanced', 'strong']).optional().default('balanced'),
  alt_text: z.string().nullable().optional(),
  cta_label: z.string().nullable().optional(),
  cta_url: z.string().nullable().optional(),
  secondary_cta_label: z.string().nullable().optional(),
  secondary_cta_url: z.string().nullable().optional(),
  open_in_new_tab: z.boolean().optional().default(false),
});

export type HeroSlideDto = z.infer<typeof HeroSlideSchema>;

export const HomeSectionSchema = z.object({
  id: z.number(),
  type: z.string(),
  eyebrow: z.string().nullable().optional(),
  title: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  config: z.record(z.string(), z.unknown()).default({}),
  items: z.array(PostSummarySchema).default([]),
  portrait: MediaSchema.nullable().optional(),
  hero_image: MediaSchema.nullable().optional(),
  hero_slides: z.array(HeroSlideSchema).optional().default([]),
  designations: z.array(z.string()).optional().default([]),
  location: z.string().nullable().optional(),
  latest_post: PostSummarySchema.nullable().optional(),
  stats: HomeStatsSchema.optional(),
});

export type HomeSectionDto = z.infer<typeof HomeSectionSchema>;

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
    content_media: ContentMediaMapSchema,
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
  content_media: ContentMediaMapSchema,
  published_at: z.string().nullable().optional(),
  seo: SeoSchema,
});

export const TalkShowSummarySchema = z.object({
  headline: z.string(),
  subheadline: z.string().nullable().optional(),
  slug: z.string(),
  mode: z.enum(['embed', 'external']),
  youtube_id: z.string().nullable().optional(),
  external_url: z.string().nullable().optional(),
  external_source_name: z.string().nullable().optional(),
  program_name: z.string().nullable().optional(),
  show_date: z.string(),
  is_featured: z.boolean(),
  thumbnail: MediaSchema.nullable().optional(),
  category: CategoryRefSchema.nullable().optional(),
});

export const TalkShowDetailSchema = TalkShowSummarySchema.extend({
  description: z.record(z.string(), z.unknown()).nullable().optional(),
  description_text: z.string().nullable().optional(),
  guests: z.array(z.record(z.string(), z.unknown())).default([]),
  hosts: z.array(z.record(z.string(), z.unknown())).default([]),
});

export const PublicationSchema = z.object({
  headline: z.string(),
  slug: z.string(),
  published_on: z.string(),
  description: z.string().nullable().optional(),
  original_url: z.string(),
  is_featured: z.boolean(),
  outlet: z.object({
    name: z.string(),
    slug: z.string(),
    logo: MediaSchema.nullable().optional(),
  }),
  category: CategoryRefSchema.nullable().optional(),
});

export const ResearchSummarySchema = z.object({
  title: z.string(),
  slug: z.string(),
  type: z.string(),
  research_status: z.string(),
  venue: z.string().nullable().optional(),
  publication_date: z.string().nullable().optional(),
  doi: z.string().nullable().optional(),
  is_featured: z.boolean(),
  thumbnail: MediaSchema.nullable().optional(),
  category: CategoryRefSchema.nullable().optional(),
});

export const ResearchDetailSchema = ResearchSummarySchema.extend({
  abstract: z.record(z.string(), z.unknown()).nullable().optional(),
  abstract_text: z.string().nullable().optional(),
  authors: z.array(z.record(z.string(), z.unknown())).default([]),
  doi_url: z.string().nullable().optional(),
  citation_text: z.string().nullable().optional(),
  citation_bibtex: z.string().nullable().optional(),
  external_url: z.string().nullable().optional(),
  keywords: z.array(z.string()).default([]),
  files: z
    .array(
      z.object({
        id: z.string(),
        label: z.string(),
        file_kind: z.string(),
        size_bytes: z.number(),
        download_count: z.number(),
        download_url: z.string(),
      }),
    )
    .default([]),
});

export const PhotoSchema = z.object({
  title: z.string(),
  slug: z.string(),
  caption: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  alt_text: z.string(),
  location_name: z.string().nullable().optional(),
  taken_at: z.string().nullable().optional(),
  exif: z.record(z.string(), z.unknown()).default({}),
  credit: z.string().nullable().optional(),
  media: MediaSchema,
  album: z.object({ title: z.string(), slug: z.string() }).nullable().optional(),
});

export type PhotoDto = z.infer<typeof PhotoSchema>;

export const AlbumSummarySchema = z.object({
  title: z.string(),
  slug: z.string(),
  description: z.string().nullable().optional(),
  event_date: z.string().nullable().optional(),
  location_name: z.string().nullable().optional(),
  photos_count: z.number(),
  cover: MediaSchema.nullable().optional(),
});

export const AlbumDetailSchema = z.object({
  title: z.string(),
  slug: z.string(),
  description: z.string().nullable().optional(),
  event_date: z.string().nullable().optional(),
  location_name: z.string().nullable().optional(),
  photos: z.array(PhotoSchema).default([]),
});

export const AchievementSchema = z.object({
  title: z.string(),
  slug: z.string(),
  type: z.string(),
  issuer: z.string().nullable().optional(),
  achieved_on: z.string(),
  description: z.string().nullable().optional(),
  url: z.string().nullable().optional(),
  is_featured: z.boolean(),
});

export const LiveEventSummarySchema = z.object({
  title: z.string(),
  slug: z.string(),
  summary: z.string().nullable().optional(),
  starts_at: z.string().nullable().optional(),
  ends_at: z.string().nullable().optional(),
  timezone: z.string().optional().default('Asia/Dhaka'),
  location: z.string().nullable().optional(),
  platform: z.string().nullable().optional(),
  state: z.enum(['upcoming', 'live', 'ended']).default('upcoming'),
  youtube_id: z.string().nullable().optional(),
  youtube_url: z.string().nullable().optional(),
  external_url: z.string().nullable().optional(),
  cta_label: z.string().nullable().optional(),
  is_featured: z.boolean().default(false),
  cover: MediaSchema.nullable().optional(),
});

export type LiveEventSummaryDto = z.infer<typeof LiveEventSummarySchema>;

export const LiveEventDetailSchema = LiveEventSummarySchema.extend({
  description: z.record(z.string(), z.unknown()).nullable().optional(),
  description_text: z.string().nullable().optional(),
});

export const LiveEventsResponseSchema = z.object({
  live: z.array(LiveEventSummarySchema).default([]),
  upcoming: z.array(LiveEventSummarySchema).default([]),
  ended: z.array(LiveEventSummarySchema).default([]),
  all: z.array(LiveEventSummarySchema).default([]),
});
