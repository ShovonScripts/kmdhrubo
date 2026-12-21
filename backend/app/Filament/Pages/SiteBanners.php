<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Forms\Components\MediaPicker;
use App\Models\Media;
use App\Services\Frontend\RevalidationClient;
use App\Services\SettingsService;
use App\Support\BannerSlots;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class SiteBanners extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|\UnitEnum|null $navigationGroup = 'Banners';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'All Site Banners';

    protected static ?string $title = 'Site & Page Banners';

    protected string $view = 'filament.pages.site-banners';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) (Auth::user()?->can('settings.manage') || Auth::user()?->can('page.update'));
    }

    public function mount(SettingsService $settings): void
    {
        $fill = [];

        foreach (BannerSlots::all() as $slotKey => $meta) {
            $fill[BannerSlots::settingKey($slotKey, 'enabled')] = (bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'enabled'), false);
            $fill[BannerSlots::settingKey($slotKey, 'image_media_id')] = $settings->get('banners', BannerSlots::settingKey($slotKey, 'image_media_id'));
            $fill[BannerSlots::settingKey($slotKey, 'eyebrow')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'eyebrow'), '');
            $fill[BannerSlots::settingKey($slotKey, 'title')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'title'), '');
            $fill[BannerSlots::settingKey($slotKey, 'subtitle')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'subtitle'), '');
            $fill[BannerSlots::settingKey($slotKey, 'cta_label')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'cta_label'), '');
            $fill[BannerSlots::settingKey($slotKey, 'link_url')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'link_url'), '');
            $fill[BannerSlots::settingKey($slotKey, 'alt_text')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'alt_text'), '');
            $fill[BannerSlots::settingKey($slotKey, 'open_in_new_tab')] = (bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'open_in_new_tab'), false);
            $fill[BannerSlots::settingKey($slotKey, 'overlay')] = (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'overlay'), 'medium');
        }

        $this->form->fill($fill);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('BannerGroups')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Homepage Banners')
                            ->icon('heroicon-o-home')
                            ->badge(count(BannerSlots::byGroup('home')))
                            ->schema($this->buildSlotSections(BannerSlots::byGroup('home'), collapsedByDefault: false)),

                        Tab::make('Page Header Banners')
                            ->icon('heroicon-o-rectangle-group')
                            ->badge(count(BannerSlots::byGroup('pages')))
                            ->schema($this->buildSlotSections(BannerSlots::byGroup('pages'), collapsedByDefault: true)),

                        Tab::make('Top Announcement Bar')
                            ->icon('heroicon-o-bars-3-bottom-left')
                            ->badge(count(BannerSlots::byGroup('global')))
                            ->schema($this->buildSlotSections(BannerSlots::byGroup('global'), collapsedByDefault: false)),
                    ]),
            ]);
    }

    public function save(SettingsService $settings, RevalidationClient $revalidation): void
    {
        $state = $this->form->getState();

        foreach (BannerSlots::keys() as $slotKey) {
            $imageRaw = $state[BannerSlots::settingKey($slotKey, 'image_media_id')] ?? null;
            $imageId = is_numeric($imageRaw) ? (int) $imageRaw : null;

            $settings->set('banners', BannerSlots::settingKey($slotKey, 'enabled'), (bool) ($state[BannerSlots::settingKey($slotKey, 'enabled')] ?? false));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'image_media_id'), $imageId);
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'eyebrow'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'eyebrow')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'title'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'title')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'subtitle'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'subtitle')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'cta_label'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'cta_label')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'link_url'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'link_url')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'alt_text'), trim((string) ($state[BannerSlots::settingKey($slotKey, 'alt_text')] ?? '')));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'open_in_new_tab'), (bool) ($state[BannerSlots::settingKey($slotKey, 'open_in_new_tab')] ?? false));
            $settings->set('banners', BannerSlots::settingKey($slotKey, 'overlay'), (string) ($state[BannerSlots::settingKey($slotKey, 'overlay')] ?? 'medium'));
        }

        $revalidation->revalidate([
            'settings',
            'home',
            'page:home',
            'posts',
            'post-list',
            'research',
            'talk-shows',
            'publications',
            'photography',
            'achievements',
            'profile',
        ]);

        Notification::make()
            ->title('Site banners saved')
            ->body('All banner placements were updated and frontend cache revalidation triggered.')
            ->success()
            ->send();
    }

    /**
     * @param  array<string, array{
     *     label: string,
     *     group: string,
     *     route: string,
     *     recommended_size: string,
     *     description: string,
     *     default_eyebrow: string
     * }>  $slots
     * @return array<int, Section>
     */
    private function buildSlotSections(array $slots, bool $collapsedByDefault): array
    {
        $sections = [];
        $index = 0;

        foreach ($slots as $slotKey => $meta) {
            $sections[] = Section::make($meta['label'])
                ->description("{$meta['description']} Route: {$meta['route']} · Recommended size: {$meta['recommended_size']}")
                ->collapsible()
                ->collapsed($collapsedByDefault && $index > 0)
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make(BannerSlots::settingKey($slotKey, 'enabled'))
                        ->label("Enable {$meta['label']}")
                        ->inline(false)
                        ->columnSpan(1),
                    Select::make(BannerSlots::settingKey($slotKey, 'overlay'))
                        ->label('Image Overlay Contrast')
                        ->options([
                            'none' => 'None (Raw Image)',
                            'light' => 'Light Scrim (30%)',
                            'medium' => 'Balanced Scrim (55%)',
                            'strong' => 'Strong Scrim (75%)',
                        ])
                        ->default('medium')
                        ->native(false)
                        ->columnSpan(1),
                    MediaPicker::make(BannerSlots::settingKey($slotKey, 'image_media_id'))
                        ->label('Banner Image')
                        ->folder('/banners')
                        ->helperText("Upload or select an image ({$meta['recommended_size']}).")
                        ->columnSpanFull(),
                    TextInput::make(BannerSlots::settingKey($slotKey, 'eyebrow'))
                        ->label('Eyebrow / Label (Optional)')
                        ->maxLength(80)
                        ->placeholder($meta['default_eyebrow']),
                    TextInput::make(BannerSlots::settingKey($slotKey, 'title'))
                        ->label('Headline / Title (Optional)')
                        ->maxLength(160)
                        ->placeholder($meta['label']),
                    Textarea::make(BannerSlots::settingKey($slotKey, 'subtitle'))
                        ->label('Subtitle / Short Copy (Optional)')
                        ->rows(2)
                        ->maxLength(320)
                        ->columnSpanFull(),
                    TextInput::make(BannerSlots::settingKey($slotKey, 'cta_label'))
                        ->label('Button Label (Optional)')
                        ->maxLength(60)
                        ->placeholder('Explore more'),
                    TextInput::make(BannerSlots::settingKey($slotKey, 'link_url'))
                        ->label('Hyperlink URL (Optional)')
                        ->maxLength(500)
                        ->placeholder('/blog or https://...'),
                    TextInput::make(BannerSlots::settingKey($slotKey, 'alt_text'))
                        ->label('Image Alt Text (Optional)')
                        ->maxLength(191)
                        ->placeholder("{$meta['label']} image"),
                    Toggle::make(BannerSlots::settingKey($slotKey, 'open_in_new_tab'))
                        ->label('Open Link in New Tab')
                        ->inline(false),
                ]);

            $index++;
        }

        return $sections;
    }

    /** @return array<string, mixed> */
    public function getStatusSummary(): array
    {
        $settings = app(SettingsService::class);
        $slots = BannerSlots::all();

        $mediaIds = [];
        $activeCount = 0;

        foreach ($slots as $slotKey => $meta) {
            if ((bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'enabled'), false)) {
                $activeCount++;
            }
            $id = $settings->get('banners', BannerSlots::settingKey($slotKey, 'image_media_id'));
            if (is_numeric($id) && (int) $id > 0) {
                $mediaIds[(int) $id] = true;
            }
        }

        $mediaMap = $mediaIds === []
            ? collect()
            : Media::query()->whereIn('id', array_keys($mediaIds))->get()->keyBy('id');

        $previews = [];
        foreach ($slots as $slotKey => $meta) {
            $id = $settings->get('banners', BannerSlots::settingKey($slotKey, 'image_media_id'));
            $media = is_numeric($id) ? $mediaMap->get((int) $id) : null;
            if (! $media) {
                continue;
            }
            $previews[] = [
                'key' => $slotKey,
                'label' => $meta['label'],
                'route' => $meta['route'],
                'enabled' => (bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'enabled'), false),
                'url' => $media->url('medium') ?? $media->url(),
            ];
        }

        return [
            'total_slots' => count($slots),
            'active_count' => $activeCount,
            'images_count' => count($previews),
            'popup_enabled' => (bool) $settings->get('announcement', 'enabled', false),
            'popup_url' => AnnouncementBanner::getUrl(),
            'hero_url' => HomeHero::getUrl(),
            'frontend_url' => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/'),
            'previews' => $previews,
        ];
    }
}
