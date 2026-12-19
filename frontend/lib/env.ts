import { z } from 'zod';

const publicEnvSchema = z.object({
  NEXT_PUBLIC_SITE_URL: z.string().url().default('http://localhost:3000'),
  NEXT_PUBLIC_API_URL: z.string().url().default('http://127.0.0.1:8000/api/v1'),
  NEXT_PUBLIC_MEDIA_HOST: z.string().min(1).default('127.0.0.1'),
  NEXT_PUBLIC_TURNSTILE_SITE_KEY: z.string().optional().default(''),
});

const serverEnvSchema = publicEnvSchema.extend({
  API_BASE_URL: z.string().url().default('http://127.0.0.1:8000/api/v1'),
  REVALIDATE_SECRET: z.string().min(16).default('local-dev-revalidate-secret-change-me'),
  PREVIEW_API_TOKEN: z.string().optional().default(''),
  DRAFT_SECRET: z.string().min(16).default('local-dev-draft-secret-change-me'),
});

export const publicEnv = publicEnvSchema.parse({
  NEXT_PUBLIC_SITE_URL: process.env.NEXT_PUBLIC_SITE_URL,
  NEXT_PUBLIC_API_URL: process.env.NEXT_PUBLIC_API_URL,
  NEXT_PUBLIC_MEDIA_HOST: process.env.NEXT_PUBLIC_MEDIA_HOST,
  NEXT_PUBLIC_TURNSTILE_SITE_KEY: process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY,
});

export type PublicEnv = z.infer<typeof publicEnvSchema>;
export type ServerEnv = z.infer<typeof serverEnvSchema>;

let cachedServerEnv: ServerEnv | null = null;

export function getServerEnv(): ServerEnv {
  if (typeof window !== 'undefined') {
    throw new Error('getServerEnv() must only be called on the server.');
  }

  if (!cachedServerEnv) {
    cachedServerEnv = serverEnvSchema.parse(process.env);
  }

  return cachedServerEnv;
}
