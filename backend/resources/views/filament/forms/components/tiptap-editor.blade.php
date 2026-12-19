@php
    $statePath = $getStatePath();
    $preset = $getPreset();
    $context = $getContext();
    $storageKey = 'kmd:editor:' . ($context['type'] ?? 'post') . ':' . ($context['id'] ?? 'new');
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            state: $wire.entangle('{{ $statePath }}'),
            editor: null,
            words: 0,
            chars: 0,
            readingMinutes: 1,
            fullscreen: false,
            savedStatus: 'Synced',
            showRecoveryBanner: false,
            pendingRecovery: null,
            mediaModalOpen: false,
            mediaItems: [],
            storageKey: '{{ $storageKey }}',
            syncTimer: null,
            init() {
                const mountEditor = () => {
                    if (!window.KmdEditor) {
                        setTimeout(mountEditor, 50);
                        return;
                    }
                    const savedRaw = localStorage.getItem(this.storageKey);
                    if (savedRaw) {
                        try {
                            const parsed = JSON.parse(savedRaw);
                            if (parsed?.json) {
                                this.pendingRecovery = parsed.json;
                                this.showRecoveryBanner = true;
                            }
                        } catch {}
                    }

                    this.editor = window.KmdEditor.createKmdEditor({
                        element: this.$refs.editorSurface,
                        content: this.state,
                        preset: '{{ $preset }}',
                        onUpdate: (json, ed) => {
                            this.updateCounts(ed);
                            this.savedStatus = 'Saving…';
                            localStorage.setItem(this.storageKey, JSON.stringify({ ts: Date.now(), json }));
                            clearTimeout(this.syncTimer);
                            this.syncTimer = setTimeout(() => {
                                this.state = json;
                                this.savedStatus = 'Saved ✓';
                            }, 800);
                        },
                    });
                    this.updateCounts(this.editor);
                };
                mountEditor();
            },
            updateCounts(ed) {
                if (!ed) return;
                const cc = ed.storage.characterCount;
                this.words = cc ? cc.words() : 0;
                this.chars = cc ? cc.characters() : 0;
                this.readingMinutes = Math.max(1, Math.ceil(this.words / 220));
            },
            restoreDraft() {
                if (this.pendingRecovery && this.editor) {
                    this.editor.commands.setContent(this.pendingRecovery);
                    this.state = this.pendingRecovery;
                }
                this.showRecoveryBanner = false;
            },
            discardDraft() {
                localStorage.removeItem(this.storageKey);
                this.showRecoveryBanner = false;
            },
            async openMediaPicker() {
                this.mediaModalOpen = true;
                const res = await fetch('/admin-api/media?kind=image');
                const json = await res.json();
                this.mediaItems = json.data || [];
            },
            insertMedia(item) {
                const alt = prompt('Alt text (leave empty only if decorative):', item.alt || '');
                this.editor.chain().focus().setFigureImage({
                    mediaId: item.id,
                    alt: alt || '',
                    decorative: !alt,
                    caption: item.caption || '',
                    credit: item.credit || '',
                    align: 'center',
                    widthPct: 100,
                }).run();
                this.mediaModalOpen = false;
            },
            insertYoutube() {
                const url = prompt('YouTube URL or Video ID:');
                if (!url || !window.KmdEditor) return;
                const id = window.KmdEditor.parseYoutubeId(url);
                if (!id) {
                    alert('Invalid YouTube URL or Video ID.');
                    return;
                }
                this.editor.chain().focus().setYoutubeEmbed({ videoId: id, align: 'center' }).run();
            },
            insertLink() {
                const url = prompt('Link URL (https://...):');
                if (!url) return;
                this.editor.chain().focus().setLink({ href: url, target: '_blank', rel: 'noopener noreferrer' }).run();
            }
        }"
        @keydown.escape.window="fullscreen = false"
        :class="{ 'is-fullscreen': fullscreen }"
        class="kmd-editor-shell"
    >
        <template x-if="showRecoveryBanner">
            <div class="flex items-center justify-between border-b border-gray-300 bg-gray-100 px-3 py-2 text-xs dark:border-gray-700 dark:bg-gray-900">
                <span>Unsaved local draft found.</span>
                <div class="flex gap-2">
                    <button type="button" @click="restoreDraft()" class="underline font-medium">Restore</button>
                    <button type="button" @click="discardDraft()" class="underline text-gray-500">Discard</button>
                </div>
            </div>
        </template>

        <div class="kmd-editor-toolbar" role="toolbar" aria-label="Formatting toolbar">
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().undo().run()" title="Undo">Undo</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().redo().run()" title="Redo">Redo</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().setParagraph().run()">P</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleHeading({ level: 2 }).run()">H2</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleHeading({ level: 3 }).run()">H3</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleBold().run()"><strong>B</strong></button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleItalic().run()"><em>I</em></button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleUnderline().run()"><u>U</u></button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleStrike().run()"><s>S</s></button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleCode().run()">Code</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleBulletList().run()">• List</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleOrderedList().run()">1. List</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleBlockquote().run()">❝ Quote</button>
            <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().setHorizontalRule().run()">―</button>
            <button type="button" class="kmd-editor-btn" @click="insertLink()">Link</button>
            @if ($preset !== 'basic')
                <button type="button" class="kmd-editor-btn" @click="openMediaPicker()">Image</button>
            @endif
            @if ($preset === 'full')
                <button type="button" class="kmd-editor-btn" @click="insertYoutube()">YouTube</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()">Table</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().toggleCodeBlock().run()">{ } Code Block</button>
            @endif
            <button type="button" class="kmd-editor-btn ml-auto" @click="fullscreen = !fullscreen" x-text="fullscreen ? 'Exit Fullscreen' : 'Fullscreen'"></button>
        </div>

        <div x-ref="editorSurface" class="flex-1 overflow-y-auto"></div>

        <div class="kmd-editor-statusbar">
            <div>
                <span x-text="`${words} words`"></span> ·
                <span x-text="`${chars} chars`"></span> ·
                <span x-text="`${readingMinutes} min read`"></span>
            </div>
            <div x-text="savedStatus"></div>
        </div>

        <template x-if="mediaModalOpen">
            <div class="fixed inset-0 z-70 flex items-center justify-center bg-black/60 p-4">
                <div class="max-h-[80vh] w-full max-w-2xl overflow-y-auto border border-gray-300 bg-white p-4 dark:border-gray-700 dark:bg-gray-950">
                    <div class="flex items-center justify-between border-b pb-2">
                        <span class="font-medium text-sm">Select Image from Media Library</span>
                        <button type="button" @click="mediaModalOpen = false" class="text-xs underline">Close</button>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        <template x-for="item in mediaItems" :key="item.id">
                            <button type="button" @click="insertMedia(item)" class="border p-2 text-left hover:bg-gray-100 dark:hover:bg-gray-900">
                                <img :src="item.url" :alt="item.alt || ''" class="h-24 w-full object-cover" />
                                <p class="mt-1 truncate text-xs" x-text="item.alt || item.id"></p>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-dynamic-component>
