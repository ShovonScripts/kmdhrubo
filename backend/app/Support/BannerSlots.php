<?php

declare(strict_types=1);

namespace App\Support;

final class BannerSlots
{
    /**
     * Ordered registry of all site-wide banner image placements.
     *
     * @return array<string, array{
     *     label: string,
     *     group: 'global'|'home'|'pages',
     *     route: string,
     *     recommended_size: string,
     *     description: string,
     *     default_eyebrow: string
     * }>
     */
    public static function all(): array
    {
        return [
            'top_bar' => [
                'label' => 'Top Announcement Bar',
                'group' => 'global',
                'route' => 'All pages (above header)',
                'recommended_size' => '1600×120 px (optional thumbnail or strip)',
                'description' => 'Slim dismissible banner strip displayed at the very top of the website above the navigation bar.',
                'default_eyebrow' => 'Announcement',
            ],
            'home_mid' => [
                'label' => 'Homepage Spotlight Banner',
                'group' => 'home',
                'route' => '/ (between content sections)',
                'recommended_size' => '1600×520 px',
                'description' => 'Full-width editorial banner placed between the Featured and Latest sections on the homepage.',
                'default_eyebrow' => 'Spotlight',
            ],
            'home_bottom' => [
                'label' => 'Homepage Pre-Footer Banner',
                'group' => 'home',
                'route' => '/ (above footer)',
                'recommended_size' => '1600×480 px',
                'description' => 'Closing visual banner near the bottom of the homepage for a book launch, talk show, or campaign.',
                'default_eyebrow' => 'Featured',
            ],
            'page_blog' => [
                'label' => 'Articles / Blog Header',
                'group' => 'pages',
                'route' => '/blog',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Articles listing page.',
                'default_eyebrow' => 'Writing',
            ],
            'page_research' => [
                'label' => 'Research Header',
                'group' => 'pages',
                'route' => '/research',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Research listing page.',
                'default_eyebrow' => 'Research',
            ],
            'page_talk_shows' => [
                'label' => 'Talk Shows Header',
                'group' => 'pages',
                'route' => '/talk-shows',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Talk Shows listing page.',
                'default_eyebrow' => 'Broadcast',
            ],
            'page_publications' => [
                'label' => 'Publications Header',
                'group' => 'pages',
                'route' => '/publications',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Publications page.',
                'default_eyebrow' => 'Publications',
            ],
            'page_photography' => [
                'label' => 'Photography Header',
                'group' => 'pages',
                'route' => '/photography',
                'recommended_size' => '1600×500 px',
                'description' => 'Visual header banner shown at the top of the Photography gallery page.',
                'default_eyebrow' => 'Visual Journalism',
            ],
            'page_achievements' => [
                'label' => 'Achievements Header',
                'group' => 'pages',
                'route' => '/achievements',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Achievements page.',
                'default_eyebrow' => 'Recognition',
            ],
            'page_life_events' => [
                'label' => 'Life Events Header',
                'group' => 'pages',
                'route' => '/life-events',
                'recommended_size' => '1600×460 px',
                'description' => 'Visual header banner shown at the top of the Life Events timeline page.',
                'default_eyebrow' => 'Timeline',
            ],
            'page_about' => [
                'label' => 'About Header',
                'group' => 'pages',
                'route' => '/about',
                'recommended_size' => '1600×500 px',
                'description' => 'Wide editorial banner shown above the biography section on the About page.',
                'default_eyebrow' => 'Profile',
            ],
            'page_contact' => [
                'label' => 'Contact Header',
                'group' => 'pages',
                'route' => '/contact',
                'recommended_size' => '1600×420 px',
                'description' => 'Editorial banner shown above the Contact correspondence section.',
                'default_eyebrow' => 'Correspondence',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function byGroup(string $group): array
    {
        return array_filter(
            self::all(),
            fn (array $slot): bool => $slot['group'] === $group,
        );
    }

    public static function settingKey(string $slotKey, string $field): string
    {
        return "{$slotKey}_{$field}";
    }
}
