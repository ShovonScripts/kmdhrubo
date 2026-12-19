@php
    $statePath = $getStatePath();
    $preset = $getPreset();
    $context = $getContext();
    $storageKey = 'kmd:editor:' . ($context['type'] ?? 'post') . ':' . ($context['id'] ?? 'new');
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="window.kmdEditorComponent({
            state: $wire.entangle('{{ $statePath }}'),
            preset: '{{ $preset }}',
            storageKey: '{{ $storageKey }}'
        })"
        x-ref="shell"
        @keydown.escape.window="if (slashOpen) { closeSlash(); } else if (linkModalOpen || youtubeModalOpen || linkCardModalOpen || mediaModalOpen) { linkModalOpen = false; youtubeModalOpen = false; linkCardModalOpen = false; mediaModalOpen = false; } else { fullscreen = false; }"
        :class="{ 'is-fullscreen': fullscreen }"
        class="kmd-editor-shell"
    >
        {{-- Local Draft Recovery Banner --}}
        <template x-if="showRecoveryBanner">
            <div class="kmd-editor-banner">
                <span>Unsaved local draft found in browser storage.</span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="restoreDraft()" class="kmd-editor-pill-action is-primary">Restore Draft</button>
                    <button type="button" @click="discardDraft()" class="kmd-editor-pill-action">Discard</button>
                </div>
            </div>
        </template>

        {{-- Studio Formatting Toolbar --}}
        <div class="kmd-editor-toolbar" role="toolbar" aria-label="Formatting toolbar">
            {{-- History --}}
            <div class="kmd-toolbar-group">
                <button type="button" class="kmd-editor-btn" :disabled="!active.canUndo" @click="editor?.chain().focus().undo().run()" title="Undo (Ctrl+Z)">↺</button>
                <button type="button" class="kmd-editor-btn" :disabled="!active.canRedo" @click="editor?.chain().focus().redo().run()" title="Redo (Ctrl+Y)">↻</button>
            </div>

            {{-- Block Selector --}}
            <div class="kmd-toolbar-group">
                <select
                    aria-label="Block style"
                    class="kmd-editor-select"
                    :value="active.h1 ? 'h1' : active.h2 ? 'h2' : active.h3 ? 'h3' : active.h4 ? 'h4' : active.blockquote ? 'quote' : active.codeBlock ? 'code' : 'p'"
                    @change="setBlockType($event.target.value)"
                >
                    <option value="p">Paragraph</option>
                    @if ($preset !== 'basic')
                        <option value="h1">Heading 1</option>
                    @endif
                    <option value="h2">Heading 2</option>
                    <option value="h3">Heading 3</option>
                    @if ($preset !== 'basic')
                        <option value="h4">Heading 4</option>
                    @endif
                    <option value="quote">Blockquote</option>
                    @if ($preset === 'full')
                        <option value="code">Code Block</option>
                    @endif
                </select>
            </div>

            {{-- Inline Marks --}}
            <div class="kmd-toolbar-group">
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.bold }" @click="editor?.chain().focus().toggleBold().run()" title="Bold (Ctrl+B)"><strong>B</strong></button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.italic }" @click="editor?.chain().focus().toggleItalic().run()" title="Italic (Ctrl+I)"><em>I</em></button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.underline }" @click="editor?.chain().focus().toggleUnderline().run()" title="Underline (Ctrl+U)"><u>U</u></button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.strike }" @click="editor?.chain().focus().toggleStrike().run()" title="Strikethrough"><s>S</s></button>
                @if ($preset === 'full')
                    <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.highlight }" @click="editor?.chain().focus().toggleHighlight().run()" title="Highlight">HL</button>
                @endif
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.code }" @click="editor?.chain().focus().toggleCode().run()" title="Inline Code">&lt;/&gt;</button>
            </div>

            {{-- Alignment --}}
            @if ($preset !== 'basic')
                <div class="kmd-toolbar-group">
                    <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.alignLeft }" @click="editor?.chain().focus().setTextAlign('left').run()" title="Align Left">≡L</button>
                    <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.alignCenter }" @click="editor?.chain().focus().setTextAlign('center').run()" title="Align Center">≡C</button>
                    <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.alignRight }" @click="editor?.chain().focus().setTextAlign('right').run()" title="Align Right">≡R</button>
                </div>
            @endif

            {{-- Lists & Blocks --}}
            <div class="kmd-toolbar-group">
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.bulletList }" @click="editor?.chain().focus().toggleBulletList().run()" title="Bullet List">• List</button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.orderedList }" @click="editor?.chain().focus().toggleOrderedList().run()" title="Numbered List">1. List</button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.blockquote }" @click="editor?.chain().focus().toggleBlockquote().run()" title="Quote">❝</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().setHorizontalRule().run()" title="Horizontal Rule">―</button>
            </div>

            {{-- Rich Inserts --}}
            <div class="kmd-toolbar-group">
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.link }" @click="openLinkModal()" title="Insert or Edit Link">Link</button>
                @if ($preset !== 'basic')
                    <button type="button" class="kmd-editor-btn" @click="openMediaPicker()" title="Insert Image from Media Library">Image</button>
                @endif
                @if ($preset === 'full')
                    <button type="button" class="kmd-editor-btn" @click="openYoutubeModal()" title="Embed YouTube Video">YouTube</button>
                    <button type="button" class="kmd-editor-btn" @click="openLinkCardModal()" title="Insert Link Card">Card</button>
                    <button type="button" class="kmd-editor-btn" :class="{ 'is-active': active.table }" @click="editor?.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()" title="Insert Table">Table</button>
                @endif
            </div>

            {{-- Studio Utilities --}}
            <div class="kmd-toolbar-group ml-auto">
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': findOpen }" @click="findOpen = !findOpen; if (findOpen) $nextTick(() => $refs.findInput?.focus())" title="Find & Replace (Ctrl+F)">Find</button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': outlineOpen }" @click="outlineOpen = !outlineOpen" title="Toggle Document Outline">Outline</button>
                <button type="button" class="kmd-editor-btn" :class="{ 'is-active': fullscreen }" @click="fullscreen = !fullscreen" x-text="fullscreen ? 'Exit Zen' : 'Zen Mode'"></button>
            </div>
        </div>

        {{-- Contextual Table Controls --}}
        <template x-if="active.table">
            <div class="kmd-editor-subbar">
                <span class="font-mono text-[10px] uppercase tracking-wider opacity-60">Table</span>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().addRowBefore().run()">+ Row Above</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().addRowAfter().run()">+ Row Below</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().addColumnAfter().run()">+ Col</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().deleteRow().run()">− Row</button>
                <button type="button" class="kmd-editor-btn" @click="editor?.chain().focus().deleteColumn().run()">− Col</button>
                <button type="button" class="kmd-editor-btn text-red-600 dark:text-red-400" @click="editor?.chain().focus().deleteTable().run()">Remove Table</button>
            </div>
        </template>

        {{-- Collapsible Find & Replace Bar --}}
        <template x-if="findOpen">
            <div class="kmd-editor-subbar flex-wrap">
                <input
                    x-ref="findInput"
                    type="text"
                    x-model="findQuery"
                    @input="refreshFindCount()"
                    @keydown.enter.prevent="runFind('find')"
                    placeholder="Find text…"
                    class="kmd-editor-mini-input"
                />
                <input
                    type="text"
                    x-model="replaceQuery"
                    placeholder="Replace with…"
                    class="kmd-editor-mini-input"
                />
                <span class="font-mono text-[11px] opacity-70" x-text="findQuery ? `${matchTotal} matches` : ''"></span>
                <button type="button" class="kmd-editor-pill-action" @click="runFind('find')">Find Next</button>
                <button type="button" class="kmd-editor-pill-action" @click="runFind('next')">Replace</button>
                <button type="button" class="kmd-editor-pill-action is-primary" @click="runFind('all')">Replace All</button>
                <button type="button" class="kmd-editor-btn ml-auto" @click="findOpen = false">✕</button>
            </div>
        </template>

        {{-- Main Workspace + Optional Outline Drawer --}}
        <div class="kmd-editor-workspace">
            <div x-ref="editorSurface" class="kmd-editor-surface"></div>

            <template x-if="outlineOpen">
                <aside class="kmd-outline-drawer" aria-label="Document outline">
                    <div class="kmd-outline-header">
                        <span>Outline</span>
                        <span class="font-mono text-[10px]" x-text="outline.length"></span>
                    </div>
                    <template x-if="outline.length === 0">
                        <p class="px-3 py-4 text-xs opacity-60">Add headings (H1–H4) to build a live outline.</p>
                    </template>
                    <ul class="space-y-0.5 p-2">
                        <template x-for="(h, idx) in outline" :key="idx">
                            <li>
                                <button
                                    type="button"
                                    @click="jumpToHeading(h.pos)"
                                    class="kmd-outline-item"
                                    :style="`padding-left: ${0.5 + (h.level - 1) * 0.65}rem`"
                                >
                                    <span class="font-mono text-[10px] opacity-50" x-text="`H${h.level}`"></span>
                                    <span class="truncate" x-text="h.text"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </aside>
            </template>
        </div>

        {{-- Slash Command Menu --}}
        <template x-if="slashOpen">
            <div
                class="kmd-slash-menu"
                :style="`top: ${slashTop}px; left: ${slashLeft}px;`"
                role="listbox"
                aria-label="Slash commands"
            >
                <div class="kmd-slash-header">
                    <span>Insert Block</span>
                    <span class="font-mono text-[10px]" x-text="slashQuery ? `/${slashQuery}` : '↑↓ Enter'"></span>
                </div>
                <template x-if="slashCommands.length === 0">
                    <div class="px-3 py-2 text-xs opacity-60">No matching block</div>
                </template>
                <template x-for="(cmd, idx) in slashCommands" :key="cmd.id">
                    <button
                        type="button"
                        @click="executeSlash(cmd)"
                        @mouseenter="slashIndex = idx"
                        class="kmd-slash-item"
                        :class="{ 'is-selected': slashIndex === idx }"
                    >
                        <span class="kmd-slash-tag" x-text="cmd.tag"></span>
                        <span class="min-w-0 flex-1 text-left">
                            <span class="block text-xs font-medium" x-text="cmd.label"></span>
                            <span class="block truncate text-[10px] opacity-60" x-text="cmd.hint"></span>
                        </span>
                    </button>
                </template>
            </div>
        </template>

        {{-- Status Bar --}}
        <div class="kmd-editor-statusbar">
            <div class="flex flex-wrap items-center gap-2">
                <span class="kmd-status-badge" x-text="activeBlockLabel"></span>
                <span x-text="`${words} words`"></span>
                <span aria-hidden="true">·</span>
                <span x-text="`${chars} chars`"></span>
                <span aria-hidden="true">·</span>
                <span x-text="`${readingMinutes} min read`"></span>
                <span class="hidden md:inline opacity-60">· Type <code>/</code> for blocks</span>
            </div>
            <div class="flex items-center gap-2 font-mono text-[11px]">
                <span x-text="savedStatus"></span>
            </div>
        </div>

        {{-- Link Glass Modal --}}
        <template x-teleport="body">
            <div x-show="linkModalOpen" x-cloak class="kmd-editor-modal-backdrop" @click.self="linkModalOpen = false">
                <div class="kmd-editor-modal max-w-md">
                    <div class="kmd-editor-modal-header">
                        <span>Link URL</span>
                        <button type="button" @click="linkModalOpen = false" class="kmd-editor-btn">✕</button>
                    </div>
                    <div class="space-y-3 p-4">
                        <div>
                            <label class="block text-xs font-medium opacity-75">Destination URL</label>
                            <input x-ref="linkUrlInput" type="url" x-model="linkUrl" @keydown.enter.prevent="applyLink()" placeholder="https://example.com" class="kmd-editor-modal-input mt-1" />
                        </div>
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" x-model="linkNewTab" />
                            <span>Open in new tab</span>
                        </label>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" x-show="active.link" @click="removeLink()" class="kmd-editor-pill-action mr-auto">Remove Link</button>
                            <button type="button" @click="linkModalOpen = false" class="kmd-editor-pill-action">Cancel</button>
                            <button type="button" @click="applyLink()" class="kmd-editor-pill-action is-primary">Apply Link</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- YouTube Glass Modal --}}
        <template x-teleport="body">
            <div x-show="youtubeModalOpen" x-cloak class="kmd-editor-modal-backdrop" @click.self="youtubeModalOpen = false">
                <div class="kmd-editor-modal max-w-lg">
                    <div class="kmd-editor-modal-header">
                        <span>Embed YouTube Video</span>
                        <button type="button" @click="youtubeModalOpen = false" class="kmd-editor-btn">✕</button>
                    </div>
                    <div class="space-y-3 p-4">
                        <div>
                            <label class="block text-xs font-medium opacity-75">YouTube URL or Video ID</label>
                            <input x-ref="ytInputEl" type="text" x-model="ytInput" @input="ytError = ''" placeholder="https://www.youtube.com/watch?v=..." class="kmd-editor-modal-input mt-1" />
                            <p x-show="ytError" class="mt-1 text-xs text-red-500" x-text="ytError"></p>
                        </div>
                        <template x-if="parsedYtId">
                            <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-800">
                                <img :src="`https://i.ytimg.com/vi/${parsedYtId}/hqdefault.jpg`" alt="YouTube preview" class="h-40 w-full object-cover" />
                            </div>
                        </template>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium opacity-75">Start at (seconds)</label>
                                <input type="number" min="0" x-model="ytStart" class="kmd-editor-modal-input mt-1" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium opacity-75">Alignment</label>
                                <select x-model="ytAlign" class="kmd-editor-modal-input mt-1">
                                    <option value="center">Center</option>
                                    <option value="left">Left</option>
                                    <option value="right">Right</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium opacity-75">Caption (optional)</label>
                            <input type="text" x-model="ytCaption" placeholder="Video caption" class="kmd-editor-modal-input mt-1" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="youtubeModalOpen = false" class="kmd-editor-pill-action">Cancel</button>
                            <button type="button" @click="applyYoutube()" class="kmd-editor-pill-action is-primary">Embed Video</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Link Card Glass Modal --}}
        <template x-teleport="body">
            <div x-show="linkCardModalOpen" x-cloak class="kmd-editor-modal-backdrop" @click.self="linkCardModalOpen = false">
                <div class="kmd-editor-modal max-w-md">
                    <div class="kmd-editor-modal-header">
                        <span>Insert Link Card</span>
                        <button type="button" @click="linkCardModalOpen = false" class="kmd-editor-btn">✕</button>
                    </div>
                    <div class="space-y-3 p-4">
                        <div>
                            <label class="block text-xs font-medium opacity-75">URL</label>
                            <input x-ref="cardUrlInput" type="url" x-model="cardUrl" placeholder="https://..." class="kmd-editor-modal-input mt-1" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium opacity-75">Title</label>
                            <input type="text" x-model="cardTitle" placeholder="Article or source title" class="kmd-editor-modal-input mt-1" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium opacity-75">Source / Provider (optional)</label>
                            <input type="text" x-model="cardProvider" placeholder="e.g. Reuters, Journal of Media Studies" class="kmd-editor-modal-input mt-1" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="linkCardModalOpen = false" class="kmd-editor-pill-action">Cancel</button>
                            <button type="button" @click="applyLinkCard()" class="kmd-editor-pill-action is-primary">Insert Card</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- Media Library + Upload Modal --}}
        <template x-teleport="body">
            <div x-show="mediaModalOpen" x-cloak class="kmd-editor-modal-backdrop" @click.self="mediaModalOpen = false">
                <div class="kmd-editor-modal max-w-4xl">
                    <div class="kmd-editor-modal-header">
                        <span>Media Studio — Select or Upload Image</span>
                        <button type="button" @click="mediaModalOpen = false" class="kmd-editor-btn">✕</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 px-4 py-3 dark:border-neutral-800">
                        <input
                            type="search"
                            x-model="mediaSearch"
                            @input.debounce.300ms="loadMedia()"
                            placeholder="Search images by title or alt…"
                            class="kmd-editor-modal-input max-w-xs"
                        />
                        <label class="kmd-editor-pill-action is-primary cursor-pointer">
                            <span x-text="mediaUploading ? 'Uploading…' : '+ Upload Image'"></span>
                            <input type="file" accept="image/*" class="hidden" @change="uploadNewMedia($event)" :disabled="mediaUploading" />
                        </label>
                    </div>
                    <p x-show="mediaUploadError" class="px-4 pt-2 text-xs text-red-500" x-text="mediaUploadError"></p>

                    <div class="grid max-h-[62vh] grid-cols-1 gap-4 overflow-y-auto p-4 md:grid-cols-12">
                        <div class="md:col-span-7">
                            <template x-if="mediaLoading">
                                <p class="py-8 text-center text-xs opacity-60">Loading media library…</p>
                            </template>
                            <template x-if="!mediaLoading && mediaItems.length === 0">
                                <p class="py-8 text-center text-xs opacity-60">No images found. Upload one above.</p>
                            </template>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <template x-for="item in mediaItems" :key="item.id">
                                    <button
                                        type="button"
                                        @click="selectMediaItem(item)"
                                        class="overflow-hidden rounded-lg border p-1.5 text-left transition-all"
                                        :class="selectedMedia?.id === item.id
                                            ? 'border-neutral-900 ring-2 ring-neutral-900 dark:border-white dark:ring-white'
                                            : 'border-neutral-200 hover:border-neutral-400 dark:border-neutral-800'"
                                    >
                                        <img :src="item.url" :alt="item.alt || ''" class="h-24 w-full rounded object-cover" />
                                        <p class="mt-1.5 truncate text-[11px] font-medium" x-text="item.alt || item.id"></p>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-800 md:col-span-5">
                            <template x-if="!selectedMedia">
                                <p class="py-12 text-center text-xs opacity-60">Select an image on the left to configure alt text, caption, and layout.</p>
                            </template>
                            <template x-if="selectedMedia">
                                <div class="space-y-3">
                                    <img :src="selectedMedia.url" :alt="mediaAlt" class="h-32 w-full rounded-lg object-cover" />
                                    <div>
                                        <label class="block text-xs font-medium opacity-75">Alt Text</label>
                                        <input type="text" x-model="mediaAlt" :disabled="mediaDecorative" placeholder="Describe the image for accessibility" class="kmd-editor-modal-input mt-1" />
                                    </div>
                                    <label class="flex items-center gap-2 text-xs">
                                        <input type="checkbox" x-model="mediaDecorative" />
                                        <span>Mark as decorative (empty alt)</span>
                                    </label>
                                    <div>
                                        <label class="block text-xs font-medium opacity-75">Caption</label>
                                        <input type="text" x-model="mediaCaption" class="kmd-editor-modal-input mt-1" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium opacity-75">Credit</label>
                                        <input type="text" x-model="mediaCredit" class="kmd-editor-modal-input mt-1" />
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-xs font-medium opacity-75">Align</label>
                                            <select x-model="mediaAlign" class="kmd-editor-modal-input mt-1">
                                                <option value="center">Center</option>
                                                <option value="left">Left</option>
                                                <option value="right">Right</option>
                                                <option value="wide">Wide</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium opacity-75">Width %</label>
                                            <select x-model="mediaWidthPct" class="kmd-editor-modal-input mt-1">
                                                <option value="100">100%</option>
                                                <option value="75">75%</option>
                                                <option value="50">50%</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="button" @click="insertSelectedMedia()" class="kmd-editor-pill-action is-primary w-full justify-center py-2">
                                        Insert Image into Body
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-dynamic-component>
