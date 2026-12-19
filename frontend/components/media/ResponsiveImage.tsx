import Image from 'next/image';
import type { MediaDto } from '@/lib/api/schemas';

type Props = {
  media: MediaDto;
  alt?: string;
  sizes?: string;
  priority?: boolean;
  className?: string;
};

export function ResponsiveImage({
  media,
  alt,
  sizes = '(max-width: 768px) 100vw, 720px',
  priority = false,
  className = 'w-full h-auto',
}: Props) {
  const resolvedAlt = alt ?? media.alt ?? '';
  const width = media.width ?? 1200;
  const height = media.height ?? 800;

  return (
    <Image
      src={media.url}
      alt={resolvedAlt}
      width={width}
      height={height}
      sizes={sizes}
      priority={priority}
      placeholder={media.blur_data_url ? 'blur' : 'empty'}
      blurDataURL={media.blur_data_url ?? undefined}
      className={className}
    />
  );
}
