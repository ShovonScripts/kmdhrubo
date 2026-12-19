import { Editor } from '@tiptap/core';
import CharacterCount from '@tiptap/extension-character-count';
import Highlight from '@tiptap/extension-highlight';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import { Table } from '@tiptap/extension-table';
import { TableCell } from '@tiptap/extension-table-cell';
import { TableHeader } from '@tiptap/extension-table-header';
import { TableRow } from '@tiptap/extension-table-row';
import TextAlign from '@tiptap/extension-text-align';
import { TextStyle } from '@tiptap/extension-text-style';
import Typography from '@tiptap/extension-typography';
import Underline from '@tiptap/extension-underline';
import StarterKit from '@tiptap/starter-kit';
import { LinkEmbed, VideoEmbed } from './extensions/EmbedNodes';
import { FigureImage } from './extensions/FigureImage';
import { YoutubeEmbed, parseYoutubeId } from './extensions/YoutubeEmbed';

export function buildExtensions(preset = 'full') {
  const base = [
    StarterKit.configure({
      heading: { levels: preset === 'basic' ? [2, 3] : [1, 2, 3, 4, 5, 6] },
    }),
    Underline,
    Link.configure({
      openOnClick: false,
      autolink: true,
      HTMLAttributes: { rel: 'noopener noreferrer' },
    }),
    CharacterCount,
    Placeholder.configure({ placeholder: 'Write your story…' }),
  ];

  if (preset === 'basic') {
    return base;
  }

  const standard = [
    ...base,
    TextAlign.configure({ types: ['heading', 'paragraph'] }),
    Typography,
    FigureImage,
  ];

  if (preset === 'standard') {
    return standard;
  }

  return [
    ...standard,
    YoutubeEmbed,
    VideoEmbed,
    LinkEmbed,
    Table.configure({ resizable: false }),
    TableRow,
    TableHeader,
    TableCell,
    TextStyle,
    Highlight.configure({ multicolor: true }),
  ];
}

export function createKmdEditor({
  element,
  content,
  preset = 'full',
  onUpdate,
}) {
  const editor = new Editor({
    element,
    extensions: buildExtensions(preset),
    content: content || { type: 'doc', attrs: { schemaVersion: 1 }, content: [{ type: 'paragraph' }] },
    editorProps: {
      attributes: {
        class: 'prose-editorial kmd-editor-content focus:outline-none min-h-[340px] p-5',
      },
    },
    onUpdate: ({ editor: ed }) => {
      const json = ed.getJSON();
      json.attrs = { ...(json.attrs || {}), schemaVersion: 1 };
      onUpdate?.(json, ed);
    },
  });

  return editor;
}

window.KmdEditor = {
  createKmdEditor,
  parseYoutubeId,
};
