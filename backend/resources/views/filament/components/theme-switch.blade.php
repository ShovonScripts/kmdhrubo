<div
    x-data="{
        isDark: localStorage.getItem('theme') === 'dark' || document.documentElement.classList.contains('dark'),
        toggle() {
            this.isDark = !this.isDark;
            const mode = this.isDark ? 'dark' : 'light';
            localStorage.setItem('theme', mode);
            document.documentElement.classList.toggle('dark', this.isDark);
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: mode }));
        }
    }"
    class="kmd-admin-theme-wrap"
>
    <button
        type="button"
        @click="toggle()"
        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        class="kmd-admin-theme-btn"
    >
        <svg x-show="isDark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
        </svg>
        <svg x-show="!isDark" x-cloak width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
        </svg>
        <span x-text="isDark ? 'Dark' : 'Light'"></span>
    </button>
</div>
