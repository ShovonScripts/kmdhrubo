@php
    $statePath = $getStatePath();
    $kind = $getKind();
    $folder = $getFolder();
    $accept = $getAccept();
    $initialMedia = $getInitialMedia();
    $altPath = $getSiblingStatePath($getAltTarget());
    $captionPath = $getSiblingStatePath($getCaptionTarget());
    $creditPath = $getSiblingStatePath($getCreditTarget());
    $config = [
        'initial' => $initialMedia,
        'kind' => $kind,
        'folder' => $folder,
        'altPath' => $altPath,
        'captionPath' => $captionPath,
        'creditPath' => $creditPath,
    ];
    $kindLabel = match ($kind) {
        'image' => 'an image',
        'document' => 'a PDF document',
        'video' => 'a video',
        'audio' => 'an audio file',
        default => 'a file',
    };
    $kindHeading = match ($kind) {
        'image' => 'Image',
        'document' => 'PDF Document',
        'video' => 'Video',
        'audio' => 'Audio File',
        default => 'File',
    };
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="window.kmdMediaPickerComponent({
            state: $wire.entangle('{{ $statePath }}').live,
            ...@js($config),
        })"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop($event)"
        @keydown.escape.window="if (modalOpen) modalOpen = false"
        class="kmd-mp-root"
        :class="{ 'is-dragging': dragging }"
    >
        {{-- Selected Media Preview Card --}}
        <template x-if="selected">
            <div class="kmd-mp-preview">
                <template x-if="isImage(selected)">
                    <div class="kmd-mp-thumb-wrap">
                        <img :src="selected.url" :alt="selected.alt || selected.original_name || ''" class="kmd-mp-thumb" />
                    </div>
                </template>
                <template x-if="!isImage(selected)">
                    <div class="kmd-mp-doc-icon">
                        <span x-text="(selected.extension || 'FILE').toUpperCase()"></span>
                    </div>
                </template>

                <div class="kmd-mp-meta">
                    <p class="kmd-mp-name" x-text="selected.original_name || selected.alt || selected.filename || 'Selected file'"></p>
                    <p class="kmd-mp-sub">
                        <template x-if="selected.width && selected.height">
                            <span x-text="`${selected.width}×${selected.height}px · `"></span>
                        </template>
                        <span x-text="formatSize(selected.size_bytes)"></span>
                        <template x-if="selected.folder && selected.folder !== '/'">
                            <span x-text="` · ${selected.folder}`"></span>
                        </template>
                    </p>
                    <div class="kmd-mp-actions">
                        <label class="kmd-mp-btn is-primary">
                            <span x-text="uploading ? 'Uploading…' : 'Upload New'"></span>
                            <input type="file" accept="{{ $accept }}" class="kmd-mp-file-input" @change="onFileChange($event)" :disabled="uploading" />
                        </label>
                        <button type="button" @click="openGallery()" class="kmd-mp-btn">
                            Choose from Gallery
                        </button>
                        <a :href="selected.url" target="_blank" rel="noopener noreferrer" class="kmd-mp-btn" title="Open file in new tab">
                            <span>Open</span>
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 17L17 7" />
                                <path d="M7 7h10v10" />
                            </svg>
                        </a>
                        <button type="button" @click="clearSelection()" class="kmd-mp-btn is-danger">
                            Remove
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Empty Dropzone State --}}
        <template x-if="!selected">
            <div class="kmd-mp-dropzone">
                <div class="kmd-mp-drop-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" x2="12" y1="3" y2="15" />
                    </svg>
                </div>
                <div class="kmd-mp-drop-text">
                    <p class="kmd-mp-drop-title">
                        <span x-text="dragging ? 'Drop {{ $kindLabel }} to upload' : 'Upload {{ $kindLabel }} or pick from gallery'"></span>
                    </p>
                    <p class="kmd-mp-drop-sub">Drag &amp; drop here, browse your device, or reuse existing library media.</p>
                </div>
                <div class="kmd-mp-actions">
                    <label class="kmd-mp-btn is-primary">
                        <span x-text="uploading ? 'Uploading…' : 'Upload from Device'"></span>
                        <input type="file" accept="{{ $accept }}" class="kmd-mp-file-input" @change="onFileChange($event)" :disabled="uploading" />
                    </label>
                    <button type="button" @click="openGallery()" class="kmd-mp-btn">
                        Choose from Gallery
                    </button>
                </div>
            </div>
        </template>

        <p x-show="error" x-cloak class="kmd-mp-error" x-text="error"></p>

        {{-- Full-Viewport Gallery Modal (teleported to escape glass backdrop containing blocks) --}}
        <template x-teleport="body">
            <div
                x-show="modalOpen"
                x-cloak
                x-transition.opacity.duration.180ms
                class="kmd-editor-modal-backdrop"
                @click.self="modalOpen = false"
            >
                <div class="kmd-editor-modal kmd-mp-modal" role="dialog" aria-modal="true" aria-label="Media Gallery">
                    <div class="kmd-editor-modal-header">
                        <span>Media Gallery — {{ $kindHeading }}</span>
                        <button type="button" @click="modalOpen = false" class="kmd-editor-btn" aria-label="Close gallery">✕</button>
                    </div>

                    <div class="kmd-mp-modal-toolbar">
                        <input
                            type="search"
                            x-model="search"
                            @input="queueSearch()"
                            placeholder="Search by filename, title, or alt text…"
                            class="kmd-editor-modal-input kmd-mp-search"
                        />
                        <label class="kmd-mp-btn is-primary">
                            <span x-text="uploading ? 'Uploading…' : '+ Upload from Device'"></span>
                            <input type="file" accept="{{ $accept }}" class="kmd-mp-file-input" @change="onFileChange($event)" :disabled="uploading" />
                        </label>
                    </div>

                    <p x-show="error" x-cloak class="kmd-mp-error kmd-mp-modal-error" x-text="error"></p>

                    <div class="kmd-mp-modal-body">
                        <template x-if="loading">
                            <p class="kmd-mp-empty">Loading gallery…</p>
                        </template>

                        <template x-if="!loading && items.length === 0">
                            <p class="kmd-mp-empty">No matching media found. Upload {{ $kindLabel }} using the button above.</p>
                        </template>

                        <template x-if="!loading && items.length > 0">
                            <div class="kmd-mp-grid">
                                <template x-for="item in items" :key="item.db_id">
                                    <button
                                        type="button"
                                        @click="chooseItem(item)"
                                        class="kmd-mp-card"
                                        :class="{ 'is-selected': Number(state) === Number(item.db_id) }"
                                    >
                                        <template x-if="isImage(item)">
                                            <img :src="item.url" :alt="item.alt || item.original_name || ''" class="kmd-mp-card-img" />
                                        </template>
                                        <template x-if="!isImage(item)">
                                            <div class="kmd-mp-card-doc">
                                                <span x-text="(item.extension || 'FILE').toUpperCase()"></span>
                                            </div>
                                        </template>
                                        <p class="kmd-mp-card-name" x-text="item.original_name || item.alt || item.filename"></p>
                                        <p class="kmd-mp-card-sub" x-text="formatSize(item.size_bytes)"></p>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-dynamic-component>
