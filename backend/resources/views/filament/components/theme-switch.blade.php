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
    class="flex items-center"
>
    <button
        type="button"
        @click="toggle()"
        :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
    >
        <x-heroicon-o-moon x-show="isDark" class="h-4 w-4" />
        <x-heroicon-o-sun x-show="!isDark" class="h-4 w-4" />
        <span x-text="isDark ? 'Dark' : 'Light'"></span>
    </button>
</div>
