import { Node, mergeAttributes } from '@tiptap/core';

export const VideoEmbed = Node.create({
  name: 'videoEmbed',
  group: 'block',
  atom: true,

  addAttributes() {
    return {
      mediaId: { default: '' },
      posterMediaId: { default: '' },
      caption: { default: '' },
    };
  },

  parseHTML() {
    return [{ tag: 'div[data-video-media-id]' }];
  },

  renderHTML({ HTMLAttributes }) {
    return [
      'div',
      mergeAttributes({
        'data-type': 'video-embed',
        'data-video-media-id': HTMLAttributes.mediaId,
        class: 'kmd-embed kmd-video',
      }),
      `Video: ${HTMLAttributes.mediaId}`,
    ];
  },
});

export const LinkEmbed = Node.create({
  name: 'linkEmbed',
  group: 'block',
  atom: true,

  addAttributes() {
    return {
      url: { default: '' },
      title: { default: '' },
      provider: { default: '' },
    };
  },

  parseHTML() {
    return [{ tag: 'div[data-link-embed-url]' }];
  },

  renderHTML({ HTMLAttributes }) {
    return [
      'div',
      mergeAttributes({
        'data-type': 'link-embed',
        'data-link-embed-url': HTMLAttributes.url,
        class: 'kmd-embed kmd-link-card',
      }),
      `${HTMLAttributes.title || HTMLAttributes.url}`,
    ];
  },
});
