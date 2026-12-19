import { Node, mergeAttributes } from '@tiptap/core';

export function parseYoutubeId(input) {
  if (!input || typeof input !== 'string') return null;
  const trimmed = input.trim();
  if (/^[A-Za-z0-9_-]{6,20}$/.test(trimmed)) {
    return trimmed;
  }
  try {
    const url = new URL(trimmed);
    if (url.hostname.includes('youtu.be')) {
      return url.pathname.replace(/^\//, '').split('/')[0] || null;
    }
    if (url.hostname.includes('youtube.com') || url.hostname.includes('youtube-nocookie.com')) {
      if (url.searchParams.has('v')) {
        return url.searchParams.get('v');
      }
      const match = url.pathname.match(/\/(?:embed|shorts|live)\/([A-Za-z0-9_-]{6,20})/);
      return match ? match[1] : null;
    }
  } catch {
    return null;
  }
  return null;
}

export const YoutubeEmbed = Node.create({
  name: 'youtubeEmbed',
  group: 'block',
  atom: true,

  addAttributes() {
    return {
      videoId: { default: '' },
      start: { default: 0 },
      caption: { default: '' },
      align: { default: 'center' },
    };
  },

  parseHTML() {
    return [{ tag: 'div[data-youtube-id]' }];
  },

  renderHTML({ HTMLAttributes }) {
    return [
      'div',
      mergeAttributes({
        'data-type': 'youtube-embed',
        'data-youtube-id': HTMLAttributes.videoId,
        class: `kmd-embed kmd-youtube align-${HTMLAttributes.align}`,
      }),
      `YouTube: https://youtu.be/${HTMLAttributes.videoId}`,
    ];
  },

  addCommands() {
    return {
      setYoutubeEmbed:
        (attrs) =>
        ({ commands }) => {
          return commands.insertContent({
            type: this.name,
            attrs,
          });
        },
    };
  },
});
