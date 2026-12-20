<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Forms\Components\MediaPicker;
use App\Services\Frontend\RevalidationClient;
use App\Services\SettingsService;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class GlobalSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & Access';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Global Settings';

    protected string $view = 'filament.pages.global-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('settings.manage');
    }

    public function mount(SettingsService $settings): void
    {
        $this->form->fill([
            'site_name' => (string) $settings->get('general', 'site_name', 'KM Dhrubo'),
            'tagline' => (string) $settings->get('general', 'tagline', ''),
            'timezone' => (string) $settings->get('general', 'timezone', 'Asia/Dhaka'),
            'locale' => (string) $settings->get('general', 'locale', 'en'),
            'footer_note' => (string) $settings->get('general', 'footer_note', ''),
            'logo_media_id' => $settings->get('branding', 'logo_media_id'),
            'favicon_media_id' => $settings->get('branding', 'favicon_media_id'),
            'og_image_media_id' => $settings->get('seo', 'og_image_media_id'),
            'title_template' => (string) $settings->get('seo', 'title_template', '%s — KM Dhrubo'),
            'twitter_handle' => (string) $settings->get('seo', 'twitter_handle', ''),
            'default_description' => (string) $settings->get('seo', 'default_description', ''),
            'robots_index' => (bool) $settings->get('seo', 'robots_index', true),
            'public_email' => (string) $settings->get('contact', 'public_email', ''),
            'location' => (string) $settings->get('contact', 'location', ''),
            'contact_categories' => array_values((array) $settings->get('contact', 'categories', [])),
            'feature_newsletter' => (bool) $settings->get('features', 'newsletter', true),
            'feature_search' => (bool) $settings->get('features', 'search', true),
            'feature_comments' => (bool) $settings->get('features', 'comments', false),
            'analytics_enabled' => (bool) $settings->get('analytics', 'enabled', true),
            'analytics_respect_dnt' => (bool) $settings->get('analytics', 'respect_dnt', true),
            'analytics_retention_days' => (int) $settings->get('analytics', 'retention_days', 180),
            'analytics_exclude_ips' => array_values((array) $settings->get('analytics', 'exclude_ips', [])),
            'announcement_enabled' => (bool) $settings->get('announcement', 'enabled', false),
            'announcement_image_media_id' => $settings->get('announcement', 'image_media_id'),
            'announcement_link_url' => (string) $settings->get('announcement', 'link_url', ''),
            'announcement_alt_text' => (string) $settings->get('announcement', 'alt_text', ''),
            'announcement_open_in_new_tab' => (bool) $settings->get('announcement', 'open_in_new_tab', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $timezones = collect(DateTimeZone::listIdentifiers())
            ->mapWithKeys(fn (string $tz): array => [$tz => $tz])
            ->all();

        return $schema
            ->statePath('data')
            ->components([
                Section::make('General Identity')
                    ->description('Core site naming, regional timezone, language, and footer attribution used across the public site and API.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('site_name')
                            ->label('Site Name')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('KM Dhrubo')
                            ->helperText('Shown in the navbar, footer, RSS feed, and default browser title.'),
                        TextInput::make('tagline')
                            ->label('Tagline')
                            ->maxLength(255)
                            ->placeholder('Journalist, Researcher & Author')
                            ->helperText('Short summary shown in the footer and site metadata.'),
                        Select::make('timezone')
                            ->label('Display Timezone')
                            ->options($timezones)
                            ->searchable()
                            ->required()
                            ->helperText('Used for publish timestamps, RSS dates, and Telegram quiet hours.'),
                        Select::make('locale')
                            ->label('Site Locale')
                            ->options([
                                'en' => 'English (en)',
                                'bn' => 'Bengali (bn)',
                                'en-US' => 'English US (en-US)',
                                'en-GB' => 'English UK (en-GB)',
                            ])
                            ->default('en')
                            ->required()
                            ->helperText('Sets the document language attribute for accessibility and SEO.'),
                        TextInput::make('footer_note')
                            ->label('Footer Summary / Attribution (Optional)')
                            ->maxLength(255)
                            ->placeholder('Independent journalism, academic research, essays, and documentary photography.')
                            ->helperText('Leave blank to use the default editorial description under the footer wordmark.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Brand Assets')
                    ->description('Upload from your device or reuse existing library images for logo, browser icon, and social link previews.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        MediaPicker::make('logo_media_id')
                            ->label('Site Logo (Optional)')
                            ->kind('image')
                            ->folder('branding')
                            ->helperText('Monochrome SVG/PNG mark exposed via /api/v1/site.'),
                        MediaPicker::make('favicon_media_id')
                            ->label('Favicon / Site Icon (Optional)')
                            ->kind('image')
                            ->folder('branding')
                            ->helperText('Square PNG/JPG (32×32 or 512×512) used as the browser tab icon.'),
                        MediaPicker::make('og_image_media_id')
                            ->label('Default Social Share (OG) Image')
                            ->kind('image')
                            ->folder('seo')
                            ->helperText('Recommended 1200×630px. Used when sharing pages that have no featured image.')
                            ->columnSpanFull(),
                    ]),

                Section::make('SEO & Discovery Defaults')
                    ->description('Fallback metadata applied across pages that do not define custom SEO overrides.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_template')
                            ->label('Title Template')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('%s — KM Dhrubo')
                            ->helperText('Use %s where the individual page title should appear.'),
                        TextInput::make('twitter_handle')
                            ->label('X / Twitter Handle (Optional)')
                            ->maxLength(40)
                            ->placeholder('@kmdhrubo')
                            ->helperText('Included in Twitter/X social card metadata.'),
                        Textarea::make('default_description')
                            ->label('Default Meta Description')
                            ->rows(3)
                            ->maxLength(170)
                            ->placeholder('Independent journalism, research, essays, talk shows, and documentary photography.')
                            ->helperText('Keep between 120–160 characters for optimal search snippets.')
                            ->columnSpanFull(),
                        Toggle::make('robots_index')
                            ->label('Allow Search Engine Indexing')
                            ->helperText('Turn off on staging environments to emit noindex/nofollow robots metadata.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Contact & Correspondence')
                    ->description('Controls the public contact details and inquiry dropdown shown on /contact.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('public_email')
                            ->label('Public Contact Email')
                            ->email()
                            ->maxLength(191)
                            ->placeholder('contact@kmdhrubo.com')
                            ->helperText('Displayed publicly on the Contact page.'),
                        TextInput::make('location')
                            ->label('Base City / Location (Optional)')
                            ->maxLength(120)
                            ->placeholder('Dhaka, Bangladesh')
                            ->helperText('Exposed via /api/v1/site for profile/contact displays.'),
                        TagsInput::make('contact_categories')
                            ->label('Contact Form Inquiry Categories')
                            ->placeholder('Type a category and press Enter')
                            ->helperText('Populate the Inquiry Type dropdown on /contact.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Features & Public Controls')
                    ->description('Enable or disable public platform modules exposed to the frontend.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('feature_newsletter')
                            ->label('Enable Newsletter')
                            ->helperText('Controls public newsletter subscription endpoints and UI availability.'),
                        Toggle::make('feature_search')
                            ->label('Enable Site Search')
                            ->helperText('Controls public archive search availability.'),
                        Toggle::make('feature_comments')
                            ->label('Enable Comments Flag')
                            ->helperText('Feature flag exposed via /api/v1/site for future comment modules.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Analytics & Privacy')
                    ->description('First-party cookie-free analytics settings. Visitor IPs are hashed daily and never stored raw.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('analytics_enabled')
                            ->label('Enable First-Party Analytics')
                            ->helperText('Turn off to stop recording incoming pageviews and events.'),
                        Toggle::make('analytics_respect_dnt')
                            ->label('Respect Do Not Track / GPC')
                            ->helperText('Skip tracking in the browser when DNT or Global Privacy Control is enabled.'),
                        TextInput::make('analytics_retention_days')
                            ->label('Raw Event Retention (Days)')
                            ->numeric()
                            ->minValue(7)
                            ->maxValue(730)
                            ->required()
                            ->helperText('Daily rollup aggregates stay forever; raw events older than this are purged.'),
                        TagsInput::make('analytics_exclude_ips')
                            ->label('Excluded IP Addresses (Optional)')
                            ->placeholder('Enter an IP (e.g. 127.0.0.1) and press Enter')
                            ->helperText('Incoming analytics events from these IPs are silently ignored.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Announcement Popup Banner')
                    ->description('Show a dismissible popup banner image with an optional hyperlink to visitors on the public site.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('announcement_enabled')
                            ->label('Enable Popup Banner')
                            ->helperText('Turn on to display the announcement image popup to site visitors.')
                            ->columnSpanFull(),
                        MediaPicker::make('announcement_image_media_id')
                            ->label('Popup Banner Image')
                            ->helperText('Select or upload the announcement banner image.')
                            ->columnSpanFull(),
                        TextInput::make('announcement_link_url')
                            ->label('Hyperlink URL (Optional)')
                            ->maxLength(500)
                            ->placeholder('https://kmdhrubo.com/blog/announcement or /blog/announcement')
                            ->helperText('Visitors clicking the banner image will be taken to this URL.'),
                        TextInput::make('announcement_alt_text')
                            ->label('Image Alt / Label (Optional)')
                            ->maxLength(191)
                            ->placeholder('Special Announcement')
                            ->helperText('Accessible description for the banner image.'),
                        Toggle::make('announcement_open_in_new_tab')
                            ->label('Open Hyperlink in New Tab')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings, RevalidationClient $revalidation): void
    {
        $state = $this->form->getState();

        $settings->set('general', 'site_name', trim((string) $state['site_name']));
        $settings->set('general', 'tagline', trim((string) ($state['tagline'] ?? '')));
        $settings->set('general', 'timezone', trim((string) $state['timezone']));
        $settings->set('general', 'locale', trim((string) ($state['locale'] ?? 'en')));
        $settings->set('general', 'footer_note', trim((string) ($state['footer_note'] ?? '')));

        $settings->set('branding', 'logo_media_id', is_numeric($state['logo_media_id'] ?? null) ? (int) $state['logo_media_id'] : null);
        $settings->set('branding', 'favicon_media_id', is_numeric($state['favicon_media_id'] ?? null) ? (int) $state['favicon_media_id'] : null);
        $settings->set('seo', 'og_image_media_id', is_numeric($state['og_image_media_id'] ?? null) ? (int) $state['og_image_media_id'] : null);

        $settings->set('seo', 'title_template', trim((string) $state['title_template']));
        $settings->set('seo', 'twitter_handle', trim((string) ($state['twitter_handle'] ?? '')));
        $settings->set('seo', 'default_description', trim((string) ($state['default_description'] ?? '')));
        $settings->set('seo', 'robots_index', (bool) ($state['robots_index'] ?? true));

        $settings->set('contact', 'public_email', trim((string) ($state['public_email'] ?? '')));
        $settings->set('contact', 'location', trim((string) ($state['location'] ?? '')));
        $settings->set('contact', 'categories', array_values(array_filter(array_map('trim', (array) ($state['contact_categories'] ?? [])))));

        $settings->set('features', 'newsletter', (bool) ($state['feature_newsletter'] ?? true));
        $settings->set('features', 'search', (bool) ($state['feature_search'] ?? true));
        $settings->set('features', 'comments', (bool) ($state['feature_comments'] ?? false));

        $settings->set('analytics', 'enabled', (bool) ($state['analytics_enabled'] ?? true));
        $settings->set('analytics', 'respect_dnt', (bool) ($state['analytics_respect_dnt'] ?? true));
        $settings->set('analytics', 'retention_days', max(7, min(730, (int) ($state['analytics_retention_days'] ?? 180))));
        $settings->set('analytics', 'exclude_ips', array_values(array_filter(array_map('trim', (array) ($state['analytics_exclude_ips'] ?? [])))));

        $announcementImageId = is_numeric($state['announcement_image_media_id'] ?? null) ? (int) $state['announcement_image_media_id'] : null;
        $announcementLinkUrl = trim((string) ($state['announcement_link_url'] ?? ''));
        $announcementEnabled = (bool) ($state['announcement_enabled'] ?? false);

        $announcementChanged =
            $announcementEnabled !== (bool) $settings->get('announcement', 'enabled', false)
            || $announcementImageId !== $settings->get('announcement', 'image_media_id')
            || $announcementLinkUrl !== (string) $settings->get('announcement', 'link_url', '');

        $settings->set('announcement', 'enabled', $announcementEnabled);
        $settings->set('announcement', 'image_media_id', $announcementImageId);
        $settings->set('announcement', 'link_url', $announcementLinkUrl);
        $settings->set('announcement', 'alt_text', trim((string) ($state['announcement_alt_text'] ?? '')));
        $settings->set('announcement', 'open_in_new_tab', (bool) ($state['announcement_open_in_new_tab'] ?? true));

        if ($announcementChanged || ! $settings->get('announcement', 'version')) {
            $settings->set('announcement', 'version', (string) time());
        }

        $revalidation->revalidate(['settings', 'home', 'menus']);

        Notification::make()
            ->title('Global settings saved')
            ->body('Database cache cleared and frontend revalidation triggered.')
            ->success()
            ->send();
    }

    public function syncFrontend(RevalidationClient $revalidation): void
    {
        $revalidation->revalidate(['settings', 'home', 'menus', 'posts', 'pages']);

        Notification::make()
            ->title('Frontend cache sync requested')
            ->body('Sent revalidation ping for settings, home, menus, posts, and pages.')
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    public function getStatusSummary(): array
    {
        $settings = app(SettingsService::class);
        $categories = (array) $settings->get('contact', 'categories', []);
        $featuresOn = array_values(array_filter([
            (bool) $settings->get('features', 'newsletter', true) ? 'Newsletter' : null,
            (bool) $settings->get('features', 'search', true) ? 'Search' : null,
            (bool) $settings->get('analytics', 'enabled', true) ? 'Analytics' : null,
        ]));

        return [
            'site_name' => (string) $settings->get('general', 'site_name', 'KM Dhrubo'),
            'timezone' => (string) $settings->get('general', 'timezone', 'Asia/Dhaka'),
            'public_email' => (string) $settings->get('contact', 'public_email', ''),
            'category_count' => count($categories),
            'features_label' => $featuresOn !== [] ? implode(' · ', $featuresOn) : 'All off',
            'robots_index' => (bool) $settings->get('seo', 'robots_index', true),
            'retention_days' => (int) $settings->get('analytics', 'retention_days', 180),
            'respect_dnt' => (bool) $settings->get('analytics', 'respect_dnt', true),
            'frontend_url' => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/'),
            'telegram_url' => TelegramSettings::getUrl(),
        ];
    }
}
