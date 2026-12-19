import { Node, mergeAttributes } from '@tiptap/core';

export const FigureImage = Node.create({
  name: 'figureImage',
  group: 'block',
  atom: true,
  draggable: true,

  addAttributes() {
    return {
      mediaId: { default: '' },
      alt: { default: '' },
      decorative: { default: false },
      caption: { default: '' },
      credit: { default: '' },
      align: { default: 'center' },
      widthPct: { default: 100 },
      link: { default: '' },
    };
  },

  parseHTML() {
    return [{ tag: 'figure[data-media-id]' }];
  },

  renderHTML({ HTMLAttributes }) {
    return [
      'figure',
      mergeAttributes({
        'data-type': 'figure-image',
        'data-media-id': HTMLAttributes.mediaId,
        'data-align': HTMLAttributes.align,
        'data-width-pct': String(HTMLAttributes.widthPct),
        class: `kmd-figure align-${HTMLAttributes.align}`,
      }),
      [
        'div',
        { class: 'kmd-figure-preview' },
        `Image: ${HTMLAttributes.alt || HTMLAttributes.mediaId}`,
      ],
      ...(HTMLAttributes.caption
        ? [['figcaption', {}, HTMLAttributes.caption]]
        : []),
    ];
  },

  addCommands() {
    return {
      setFigureImage:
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
