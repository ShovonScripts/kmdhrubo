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
    Placeholder.configure({
      placeholder: 'Begin writing… type "/" for commands or use the studio toolbar above.',
    }),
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

export function getActiveState(editor) {
  if (!editor) return {};
  return {
    paragraph: editor.isActive('paragraph'),
    h1: editor.isActive('heading', { level: 1 }),
    h2: editor.isActive('heading', { level: 2 }),
    h3: editor.isActive('heading', { level: 3 }),
    h4: editor.isActive('heading', { level: 4 }),
    bold: editor.isActive('bold'),
    italic: editor.isActive('italic'),
    underline: editor.isActive('underline'),
    strike: editor.isActive('strike'),
    code: editor.isActive('code'),
    highlight: editor.isActive('highlight'),
    bulletList: editor.isActive('bulletList'),
    orderedList: editor.isActive('orderedList'),
    blockquote: editor.isActive('blockquote'),
    codeBlock: editor.isActive('codeBlock'),
    link: editor.isActive('link'),
    table: editor.isActive('table'),
    alignLeft: editor.isActive({ textAlign: 'left' }),
    alignCenter: editor.isActive({ textAlign: 'center' }),
    alignRight: editor.isActive({ textAlign: 'right' }),
    alignJustify: editor.isActive({ textAlign: 'justify' }),
    canUndo: editor.can().undo(),
    canRedo: editor.can().redo(),
  };
}

export function getOutline(editor) {
  if (!editor) return [];
  const items = [];
  editor.state.doc.descendants((node, pos) => {
    if (node.type.name === 'heading') {
      items.push({
        level: node.attrs.level || 2,
        text: node.textContent.trim() || 'Untitled section',
        pos: pos + 1,
      });
    }
  });
  return items;
}

export function countMatches(editor, query) {
  if (!editor || !query) return 0;
  const needle = query.toLowerCase();
  let count = 0;
  editor.state.doc.descendants((node) => {
    if (node.isText && node.text) {
      const hay = node.text.toLowerCase();
      let idx = 0;
      while ((idx = hay.indexOf(needle, idx)) !== -1) {
        count++;
        idx += needle.length;
      }
    }
  });
  return count;
}

export function findAndReplace(editor, query, replacement, mode = 'next') {
  if (!editor || !query) return 0;
  const needle = query.toLowerCase();
  const matches = [];

  editor.state.doc.descendants((node, pos) => {
    if (node.isText && node.text) {
      const hay = node.text.toLowerCase();
      let idx = 0;
      while ((idx = hay.indexOf(needle, idx)) !== -1) {
        matches.push({ from: pos + idx, to: pos + idx + query.length });
        idx += query.length;
      }
    }
  });

  if (matches.length === 0) return 0;

  if (mode === 'all') {
    const tr = editor.state.tr;
    for (let i = matches.length - 1; i >= 0; i--) {
      tr.insertText(replacement, matches[i].from, matches[i].to);
    }
    editor.view.dispatch(tr);
    return matches.length;
  }

  const cursor = editor.state.selection.from;
  const next = matches.find((m) => m.from >= cursor) || matches[0];
  if (mode === 'find') {
    editor.chain().focus().setTextSelection({ from: next.from, to: next.to }).scrollIntoView().run();
    return 1;
  }

  editor.chain().focus().insertContentAt({ from: next.from, to: next.to }, replacement).run();
  return 1;
}

export function createKmdEditor({
  element,
  content,
  preset = 'full',
  onUpdate,
  onSelection,
  onSlashKey,
}) {
  const editor = new Editor({
    element,
    extensions: buildExtensions(preset),
    content: content || { type: 'doc', attrs: { schemaVersion: 1 }, content: [{ type: 'paragraph' }] },
    editorProps: {
      attributes: {
        class: 'prose-editorial kmd-editor-content focus:outline-none min-h-[420px] px-6 py-6 md:px-10 md:py-8',
      },
      handleKeyDown: (view, event) => {
        if (onSlashKey && onSlashKey(view, event)) {
          return true;
        }
        return false;
      },
    },
    onUpdate: ({ editor: ed }) => {
      const json = ed.getJSON();
      json.attrs = { ...(json.attrs || {}), schemaVersion: 1 };
      onUpdate?.(json, ed);
      onSelection?.(ed);
    },
    onSelectionUpdate: ({ editor: ed }) => {
      onSelection?.(ed);
    },
    onTransaction: ({ editor: ed }) => {
      onSelection?.(ed);
    },
  });

  return editor;
}

export function kmdEditorComponent({ state, preset = 'full', storageKey = 'kmd:editor:new' }) {
  return {
    state,
    preset,
    storageKey,
    editor: null,
    active: {},
    outline: [],
    outlineOpen: false,
    findOpen: false,
    findQuery: '',
    replaceQuery: '',
    matchTotal: 0,
    words: 0,
    chars: 0,
    readingMinutes: 1,
    fullscreen: false,
    savedStatus: 'Synced',
    showRecoveryBanner: false,
    pendingRecovery: null,
    syncTimer: null,

    slashOpen: false,
    slashQuery: '',
    slashIndex: 0,
    slashTop: 64,
    slashLeft: 24,
    slashFrom: null,

    linkModalOpen: false,
    linkUrl: '',
    linkNewTab: true,

    youtubeModalOpen: false,
    ytInput: '',
    ytStart: 0,
    ytCaption: '',
    ytAlign: 'center',
    ytError: '',

    linkCardModalOpen: false,
    cardUrl: '',
    cardTitle: '',
    cardProvider: '',

    mediaModalOpen: false,
    mediaLoading: false,
    mediaUploading: false,
    mediaUploadError: '',
    mediaSearch: '',
    mediaItems: [],
    selectedMedia: null,
    mediaAlt: '',
    mediaDecorative: false,
    mediaCaption: '',
    mediaCredit: '',
    mediaAlign: 'center',
    mediaWidthPct: 100,

    get slashCommands() {
      const all = [
        { id: 'h2', label: 'Heading 2', hint: 'Major section', tag: 'H2', run: () => this.editor.chain().focus().toggleHeading({ level: 2 }).run() },
        { id: 'h3', label: 'Heading 3', hint: 'Subsection', tag: 'H3', run: () => this.editor.chain().focus().toggleHeading({ level: 3 }).run() },
        { id: 'quote', label: 'Blockquote', hint: 'Pull quote or citation', tag: '❝', run: () => this.editor.chain().focus().toggleBlockquote().run() },
        { id: 'bullet', label: 'Bullet List', hint: 'Unordered items', tag: '•', run: () => this.editor.chain().focus().toggleBulletList().run() },
        { id: 'ordered', label: 'Numbered List', hint: 'Ordered steps', tag: '1.', run: () => this.editor.chain().focus().toggleOrderedList().run() },
        { id: 'hr', label: 'Section Divider', hint: 'Horizontal rule', tag: '―', run: () => this.editor.chain().focus().setHorizontalRule().run() },
      ];
      if (this.preset !== 'basic') {
        all.push({ id: 'image', label: 'Figure Image', hint: 'From Media Library or upload', tag: 'IMG', run: () => this.openMediaPicker() });
      }
      if (this.preset === 'full') {
        all.push(
          { id: 'youtube', label: 'YouTube Video', hint: 'Privacy-enhanced embed', tag: 'YT', run: () => this.openYoutubeModal() },
          { id: 'linkcard', label: 'Link Card', hint: 'Bookmark / reference card', tag: 'URL', run: () => this.openLinkCardModal() },
          { id: 'table', label: 'Table (3×3)', hint: 'Structured data grid', tag: 'TBL', run: () => this.editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run() },
          { id: 'code', label: 'Code Block', hint: 'Monospace snippet', tag: '{ }', run: () => this.editor.chain().focus().toggleCodeBlock().run() },
        );
      }
      if (!this.slashQuery) return all;
      const q = this.slashQuery.toLowerCase();
      return all.filter((c) => c.label.toLowerCase().includes(q) || c.hint.toLowerCase().includes(q) || c.id.includes(q));
    },

    get parsedYtId() {
      return parseYoutubeId(this.ytInput);
    },

    get activeBlockLabel() {
      if (this.active.h1) return 'H1';
      if (this.active.h2) return 'H2';
      if (this.active.h3) return 'H3';
      if (this.active.h4) return 'H4';
      if (this.active.blockquote) return 'Quote';
      if (this.active.codeBlock) return 'Code';
      if (this.active.table) return 'Table';
      if (this.active.bulletList) return 'List';
      if (this.active.orderedList) return 'Ordered';
      return 'Paragraph';
    },

    init() {
      const savedRaw = localStorage.getItem(this.storageKey);
      if (savedRaw) {
        try {
          const parsed = JSON.parse(savedRaw);
          if (parsed?.json && !this.state) {
            this.pendingRecovery = parsed.json;
            this.showRecoveryBanner = true;
          }
        } catch {}
      }

      this.editor = createKmdEditor({
        element: this.$refs.editorSurface,
        content: this.state,
        preset: this.preset,
        onUpdate: (json, ed) => {
          this.updateCounts(ed);
          this.outline = getOutline(ed);
          this.savedStatus = 'Saving…';
          try {
            localStorage.setItem(this.storageKey, JSON.stringify({ ts: Date.now(), json }));
          } catch {}
          clearTimeout(this.syncTimer);
          this.syncTimer = setTimeout(() => {
            this.state = json;
            this.savedStatus = 'Saved ✓';
          }, 700);
        },
        onSelection: (ed) => {
          this.active = getActiveState(ed);
          if (this.slashOpen) {
            this.syncSlashFilter(ed);
          }
        },
        onSlashKey: (view, event) => this.handleEditorKeyDown(view, event),
      });

      this.updateCounts(this.editor);
      this.active = getActiveState(this.editor);
      this.outline = getOutline(this.editor);
    },

    handleEditorKeyDown(view, event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'f') {
        event.preventDefault();
        this.findOpen = true;
        this.$nextTick(() => this.$refs.findInput?.focus());
        return true;
      }

      if (this.slashOpen) {
        const cmds = this.slashCommands;
        if (event.key === 'ArrowDown') {
          event.preventDefault();
          this.slashIndex = cmds.length ? (this.slashIndex + 1) % cmds.length : 0;
          return true;
        }
        if (event.key === 'ArrowUp') {
          event.preventDefault();
          this.slashIndex = cmds.length ? (this.slashIndex - 1 + cmds.length) % cmds.length : 0;
          return true;
        }
        if (event.key === 'Enter' && cmds.length > 0) {
          event.preventDefault();
          this.executeSlash(cmds[this.slashIndex] || cmds[0]);
          return true;
        }
        if (event.key === 'Escape') {
          event.preventDefault();
          this.closeSlash();
          return true;
        }
      }

      if (event.key === '/' && !event.ctrlKey && !event.metaKey) {
        const { from } = view.state.selection;
        const textBefore = view.state.doc.textBetween(Math.max(0, from - 1), from, '\n');
        if (textBefore === '' || textBefore === ' ' || textBefore === '\n') {
          setTimeout(() => this.openSlashAtCursor(), 10);
        }
      }

      return false;
    },

    openSlashAtCursor() {
      if (!this.editor) return;
      const { from } = this.editor.state.selection;
      const shellRect = this.$refs.shell.getBoundingClientRect();
      const coords = this.editor.view.coordsAtPos(from);
      this.slashFrom = from - 1;
      this.slashQuery = '';
      this.slashIndex = 0;
      this.slashTop = Math.max(56, Math.min(coords.bottom - shellRect.top + 8, shellRect.height - 260));
      this.slashLeft = Math.max(16, Math.min(coords.left - shellRect.left, shellRect.width - 280));
      this.slashOpen = true;
    },

    syncSlashFilter(ed) {
      if (this.slashFrom === null) return;
      const { from } = ed.state.selection;
      if (from <= this.slashFrom) {
        this.closeSlash();
        return;
      }
      const slice = ed.state.doc.textBetween(this.slashFrom, from, '\n');
      if (!slice.startsWith('/') || slice.includes('\n') || slice.includes(' ')) {
        this.closeSlash();
        return;
      }
      this.slashQuery = slice.slice(1);
      this.slashIndex = 0;
    },

    executeSlash(cmd) {
      if (!this.editor || !cmd) return;
      const to = this.editor.state.selection.from;
      if (this.slashFrom !== null && to >= this.slashFrom) {
        this.editor.chain().focus().deleteRange({ from: this.slashFrom, to }).run();
      }
      this.closeSlash();
      cmd.run();
    },

    closeSlash() {
      this.slashOpen = false;
      this.slashQuery = '';
      this.slashIndex = 0;
      this.slashFrom = null;
    },

    updateCounts(ed) {
      if (!ed) return;
      const cc = ed.storage.characterCount;
      this.words = cc ? cc.words() : 0;
      this.chars = cc ? cc.characters() : 0;
      this.readingMinutes = Math.max(1, Math.ceil(this.words / 220));
    },

    setBlockType(value) {
      if (!this.editor) return;
      const chain = this.editor.chain().focus();
      if (value === 'p') chain.setParagraph().run();
      else if (value.startsWith('h')) chain.toggleHeading({ level: Number(value.slice(1)) }).run();
      else if (value === 'quote') chain.toggleBlockquote().run();
      else if (value === 'code') chain.toggleCodeBlock().run();
    },

    jumpToHeading(pos) {
      if (!this.editor) return;
      this.editor.chain().focus().setTextSelection(pos).scrollIntoView().run();
    },

    refreshFindCount() {
      this.matchTotal = this.editor ? countMatches(this.editor, this.findQuery) : 0;
    },

    runFind(mode) {
      if (!this.editor || !this.findQuery) return;
      findAndReplace(this.editor, this.findQuery, this.replaceQuery, mode);
      this.refreshFindCount();
    },

    restoreDraft() {
      if (this.pendingRecovery && this.editor) {
        this.editor.commands.setContent(this.pendingRecovery);
        this.state = this.pendingRecovery;
        this.updateCounts(this.editor);
        this.outline = getOutline(this.editor);
      }
      this.showRecoveryBanner = false;
    },

    discardDraft() {
      localStorage.removeItem(this.storageKey);
      this.showRecoveryBanner = false;
    },

    openLinkModal() {
      const attrs = this.editor?.getAttributes('link') || {};
      this.linkUrl = attrs.href || '';
      this.linkNewTab = attrs.target ? attrs.target === '_blank' : true;
      this.linkModalOpen = true;
      this.$nextTick(() => this.$refs.linkUrlInput?.focus());
    },

    applyLink() {
      const url = this.linkUrl.trim();
      if (!url) {
        this.editor?.chain().focus().unsetLink().run();
      } else {
        this.editor?.chain().focus().setLink({
          href: url,
          target: this.linkNewTab ? '_blank' : null,
          rel: this.linkNewTab ? 'noopener noreferrer' : null,
        }).run();
      }
      this.linkModalOpen = false;
    },

    removeLink() {
      this.editor?.chain().focus().unsetLink().run();
      this.linkModalOpen = false;
    },

    openYoutubeModal() {
      this.ytInput = '';
      this.ytStart = 0;
      this.ytCaption = '';
      this.ytAlign = 'center';
      this.ytError = '';
      this.youtubeModalOpen = true;
      this.$nextTick(() => this.$refs.ytInputEl?.focus());
    },

    applyYoutube() {
      const id = this.parsedYtId;
      if (!id) {
        this.ytError = 'Enter a valid YouTube URL or 11-character Video ID.';
        return;
      }
      this.editor?.chain().focus().setYoutubeEmbed({
        videoId: id,
        start: Math.max(0, Number(this.ytStart) || 0),
        caption: this.ytCaption.trim(),
        align: this.ytAlign,
      }).run();
      this.youtubeModalOpen = false;
    },

    openLinkCardModal() {
      this.cardUrl = '';
      this.cardTitle = '';
      this.cardProvider = '';
      this.linkCardModalOpen = true;
      this.$nextTick(() => this.$refs.cardUrlInput?.focus());
    },

    applyLinkCard() {
      const url = this.cardUrl.trim();
      if (!url) return;
      this.editor?.chain().focus().insertContent({
        type: 'linkEmbed',
        attrs: {
          url,
          title: this.cardTitle.trim() || url,
          provider: this.cardProvider.trim(),
        },
      }).run();
      this.linkCardModalOpen = false;
    },

    async openMediaPicker() {
      this.mediaModalOpen = true;
      this.selectedMedia = null;
      this.mediaUploadError = '';
      await this.loadMedia();
    },

    async loadMedia() {
      this.mediaLoading = true;
      try {
        const q = encodeURIComponent(this.mediaSearch.trim());
        const res = await fetch(`/admin-api/media?kind=image${q ? `&q=${q}` : ''}`);
        const json = await res.json();
        this.mediaItems = json.data || [];
      } catch {
        this.mediaItems = [];
      } finally {
        this.mediaLoading = false;
      }
    },

    selectMediaItem(item) {
      this.selectedMedia = item;
      this.mediaAlt = item.alt || '';
      this.mediaDecorative = false;
      this.mediaCaption = item.caption || '';
      this.mediaCredit = item.credit || '';
      this.mediaAlign = 'center';
      this.mediaWidthPct = 100;
    },

    async uploadNewMedia(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      this.mediaUploading = true;
      this.mediaUploadError = '';
      try {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('folder', 'posts');
        const meta = document.querySelector('meta[name="csrf-token"]');
        const token = meta ? meta.getAttribute('content') || '' : '';
        const res = await fetch('/admin-api/media/upload', {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
          body: fd,
        });
        const json = await res.json();
        if (!res.ok) {
          this.mediaUploadError = json.message || 'Upload failed.';
          return;
        }
        if (json.data) {
          this.mediaItems = [json.data, ...this.mediaItems];
          this.selectMediaItem(json.data);
        }
      } catch {
        this.mediaUploadError = 'Upload error. Please try again.';
      } finally {
        this.mediaUploading = false;
        event.target.value = '';
      }
    },

    insertSelectedMedia() {
      if (!this.selectedMedia || !this.editor) return;
      const alt = this.mediaDecorative ? '' : this.mediaAlt.trim();
      this.editor.chain().focus().setFigureImage({
        mediaId: this.selectedMedia.id,
        alt,
        decorative: this.mediaDecorative || !alt,
        caption: this.mediaCaption.trim(),
        credit: this.mediaCredit.trim(),
        align: this.mediaAlign,
        widthPct: Number(this.mediaWidthPct) || 100,
        link: '',
      }).run();
      this.mediaModalOpen = false;
    },
  };
}

export function kmdMediaPickerComponent({
  state,
  initial = null,
  kind = 'image',
  folder = '/',
  altPath = null,
  captionPath = null,
  creditPath = null,
}) {
  return {
    state,
    selected: initial,
    kind,
    folder,
    altPath,
    captionPath,
    creditPath,
    dragging: false,
    uploading: false,
    error: '',
    modalOpen: false,
    loading: false,
    search: '',
    items: [],
    searchTimer: null,

    formatSize(bytes) {
      const n = Number(bytes) || 0;
      if (n < 1024) return `${n} B`;
      if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
      return `${(n / (1024 * 1024)).toFixed(2)} MB`;
    },

    isImage(item) {
      if (!item) return false;
      return item.kind === 'image' || /^image\//.test(item.mime_type || '');
    },

    applySiblingDefaults(item) {
      if (!item || !this.$wire) return;
      const syncIfEmpty = (path, val) => {
        if (!path || !val) return;
        Promise.resolve(this.$wire.get(path))
          .then((current) => {
            if (current === null || current === undefined || String(current).trim() === '') {
              this.$wire.set(path, val);
            }
          })
          .catch(() => {});
      };
      syncIfEmpty(this.altPath, item.alt || item.original_name || '');
      syncIfEmpty(this.captionPath, item.caption || '');
      syncIfEmpty(this.creditPath, item.credit || '');
    },

    chooseItem(item) {
      if (!item) return;
      this.selected = item;
      this.state = Number(item.db_id);
      this.error = '';
      this.modalOpen = false;
      this.applySiblingDefaults(item);
    },

    clearSelection() {
      this.selected = null;
      this.state = null;
      this.error = '';
    },

    async openGallery() {
      this.modalOpen = true;
      this.error = '';
      await this.loadItems();
    },

    queueSearch() {
      clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => {
        this.loadItems();
      }, 250);
    },

    async loadItems() {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        if (this.kind) params.set('kind', this.kind);
        if (this.search.trim()) params.set('q', this.search.trim());
        const res = await fetch(`/admin-api/media?${params.toString()}`, {
          headers: { Accept: 'application/json' },
        });
        const json = await res.json();
        this.items = Array.isArray(json.data) ? json.data : [];
      } catch {
        this.items = [];
      } finally {
        this.loading = false;
      }
    },

    async uploadFile(file) {
      if (!file) return;
      this.uploading = true;
      this.error = '';
      try {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('folder', this.folder || '/');
        const meta = document.querySelector('meta[name="csrf-token"]');
        const token = meta ? meta.getAttribute('content') || '' : '';
        const res = await fetch('/admin-api/media/upload', {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': token,
            Accept: 'application/json',
          },
          body: fd,
        });
        const json = await res.json();
        if (!res.ok) {
          this.error = json.message || 'Upload failed. Please check file type and size.';
          return;
        }
        if (json.data) {
          if (this.modalOpen) {
            this.items = [json.data, ...this.items.filter((i) => i.db_id !== json.data.db_id)];
          }
          this.chooseItem(json.data);
        }
      } catch {
        this.error = 'Upload failed due to a network error.';
      } finally {
        this.uploading = false;
      }
    },

    onFileChange(event) {
      const file = event.target.files?.[0];
      if (file) {
        void this.uploadFile(file);
      }
      event.target.value = '';
    },

    onDrop(event) {
      this.dragging = false;
      const file = event.dataTransfer?.files?.[0];
      if (file) {
        void this.uploadFile(file);
      }
    },
  };
}

window.kmdEditorComponent = kmdEditorComponent;
window.kmdMediaPickerComponent = kmdMediaPickerComponent;

window.KmdEditor = {
  createKmdEditor,
  parseYoutubeId,
  getActiveState,
  getOutline,
  countMatches,
  findAndReplace,
  kmdEditorComponent,
  kmdMediaPickerComponent,
};
