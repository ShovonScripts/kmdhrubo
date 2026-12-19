@php
    $url = trim((string) ($youtubeUrl ?? ''));
    $videoId = $url !== '' ? \App\Models\TalkShow::extractYoutubeId($url) : null;
@endphp

@if ($videoId)
    <div class="kmd-tg-chat-row" style="gap:1rem;align-items:center;">
        <img
            src="https://i.ytimg.com/vi/{{ $videoId }}/mqdefault.jpg"
            alt="YouTube thumbnail preview"
            style="width:144px;height:81px;object-fit:cover;border-radius:0.55rem;border:1px solid var(--kmd-admin-border);flex-shrink:0;"
        />
        <div class="kmd-tg-chat-info" style="flex:1;min-width:0;">
            <span class="kmd-tg-chat-title">YouTube video detected</span>
            <span class="kmd-tg-chat-meta kmd-tg-mono">Video ID: {{ $videoId }}</span>
            <span class="kmd-tg-chat-meta">Upload a custom thumbnail below if you want to override the default YouTube frame.</span>
        </div>
        <a
            href="https://www.youtube.com/watch?v={{ $videoId }}"
            target="_blank"
            rel="noopener noreferrer"
            class="kmd-tg-mini-btn"
            style="text-decoration:none;gap:0.35rem;flex-shrink:0;"
        >
            <span>Open</span>
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 17L17 7" />
                <path d="M7 7h10v10" />
            </svg>
        </a>
    </div>
@elseif ($url !== '')
    <p class="kmd-mp-error" style="margin-top:0;">Could not extract a valid YouTube Video ID from this URL. Paste a standard youtube.com/watch?v=..., youtu.be/..., shorts/, or live/ link.</p>
@else
    <p class="kmd-tg-chat-meta" style="margin:0;">Paste a YouTube link above to preview its thumbnail and verify the Video ID automatically.</p>
@endif
