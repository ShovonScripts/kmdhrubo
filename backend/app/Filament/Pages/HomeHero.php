<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\ContentStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\PageResource;
use App\Models\Media;
use App\Models\Page as PageModel;
use App\Models\PageSection;
use App\Models\Profile;
use App\Services\Frontend\RevalidationClient;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class HomeHero extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Site & Pages';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Home Hero';

    protected static ?string $title = 'Home Hero Section';

    protected string $view = 'filament.pages.home-hero';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return (bool) ($user?->can('page.update') || $user?->can('settings.manage'));
    }

    public function mount(): void
    {
        $heroSection = $this->findOrCreateHeroSection();
        $config = is_array($heroSection->config) ? $heroSection->config : [];

        $this->form->fill([
            'is_enabled' => (bool) $heroSection->is_enabled,
            'hero_preset' => (string) ($config['preset'] ?? 'editorial-glass'),
            'hero_image_media_id' => $config['hero_image_media_id'] ?? null,
            'hero_image_mode' => (string) ($config['hero_image_mode'] ?? 'auto'),
            'hero_image_overlay' => (string) ($config['hero_image_overlay'] ?? 'balanced'),
            'hero_image_alt' => (string) ($config['hero_image_alt'] ?? ''),
            'hero_image_caption' => (string) ($config['hero_image_caption'] ?? ''),
            'hero_headline' => (string) ($config['headline'] ?? 'KM Dhrubo'),
            'hero_intro' => (string) ($config['intro'] ?? ''),
            'hero_cta_primary_label' => (string) ($config['cta_primary']['label'] ?? 'Read the work'),
            'hero_cta_primary_url' => (string) ($config['cta_primary']['url'] ?? '/blog'),
            'hero_cta_secondary_label' => (string) ($config['cta_secondary']['label'] ?? 'Get in touch'),
            'hero_cta_secondary_url' => (string) ($config['cta_secondary']['url'] ?? '/contact'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Visual Hero Template')
                    ->description('Choose the layout preset for the homepage hero stage and toggle its visibility.')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_enabled')
                            ->label('Show Hero Section on Homepage')
                            ->default(true)
                            ->inline(false),
                        ViewField::make('hero_preset')
                            ->label('Hero Template Preset (Visual Preview & Selection)')
                            ->view('filament.forms.components.hero-preset-picker')
                            ->columnSpanFull()
                            ->default('editorial-glass'),
                    ]),

                Section::make('Hero Image & Visual Treatment')
                    ->description('Upload or select a custom portrait/banner image for the homepage hero. Leave empty to fall back to your Profile portrait.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        MediaPicker::make('hero_image_media_id')
                            ->label('Hero Portrait / Banner Image')
                            ->folder('/banners')
                            ->helperText('Recommended: 1200×1500 px for Split Portrait, or 1600×900 px for background banner mode.')
                            ->columnSpanFull(),
                        Select::make('hero_image_mode')
                            ->label('Image Display Mode')
                            ->options([
                                'auto' => 'Auto (best fit for active preset)',
                                'frame' => 'Portrait / Framed Card',
                                'background' => 'Full Background Banner',
                                'hidden' => 'Hide Image (text only)',
                            ])
                            ->default('auto')
                            ->native(false),
                        Select::make('hero_image_overlay')
                            ->label('Background Overlay Strength')
                            ->helperText('Controls readability scrim when displayed as a background banner.')
                            ->options([
                                'light' => 'Light (35%)',
                                'balanced' => 'Balanced (55%)',
                                'strong' => 'Strong (75%)',
                            ])
                            ->default('balanced')
                            ->native(false),
                        TextInput::make('hero_image_alt')
                            ->label('Image Alt Text (Optional)')
                            ->maxLength(191)
                            ->placeholder('KM Dhrubo editorial portrait'),
                        TextInput::make('hero_image_caption')
                            ->label('Caption / Credit (Optional)')
                            ->maxLength(160)
                            ->placeholder('Dhaka, Bangladesh'),
                    ]),

                Section::make('Headline, Intro & Call-to-Action Buttons')
                    ->description('Customize the editorial headline, intro copy, and primary/secondary action buttons.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('hero_headline')
                            ->label('Hero Headline')
                            ->required()
                            ->maxLength(160)
                            ->placeholder('KM Dhrubo')
                            ->columnSpanFull(),
                        Textarea::make('hero_intro')
                            ->label('Hero Intro')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Journalist, researcher, author, talk-show host and photographer.')
                            ->columnSpanFull(),
                        TextInput::make('hero_cta_primary_label')
                            ->label('Primary Button Label')
                            ->maxLength(60)
                            ->placeholder('Read the work'),
                        TextInput::make('hero_cta_primary_url')
                            ->label('Primary Button URL')
                            ->maxLength(180)
                            ->placeholder('/blog'),
                        TextInput::make('hero_cta_secondary_label')
                            ->label('Secondary Button Label')
                            ->maxLength(60)
                            ->placeholder('Get in touch'),
                        TextInput::make('hero_cta_secondary_url')
                            ->label('Secondary Button URL')
                            ->maxLength(180)
                            ->placeholder('/contact'),
                    ]),
            ]);
    }

    public function save(RevalidationClient $revalidation): void
    {
        $state = $this->form->getState();
        $heroSection = $this->findOrCreateHeroSection();

        $heroImageId = is_numeric($state['hero_image_media_id'] ?? null)
            ? (int) $state['hero_image_media_id']
            : null;

        $heroSection->update([
            'is_enabled' => (bool) ($state['is_enabled'] ?? true),
            'config' => [
                'preset' => (string) ($state['hero_preset'] ?? 'editorial-glass'),
                'hero_image_media_id' => $heroImageId,
                'hero_image_mode' => (string) ($state['hero_image_mode'] ?? 'auto'),
                'hero_image_overlay' => (string) ($state['hero_image_overlay'] ?? 'balanced'),
                'hero_image_alt' => trim((string) ($state['hero_image_alt'] ?? '')),
                'hero_image_caption' => trim((string) ($state['hero_image_caption'] ?? '')),
                'headline' => trim((string) ($state['hero_headline'] ?? 'KM Dhrubo')),
                'intro' => trim((string) ($state['hero_intro'] ?? '')),
                'cta_primary' => [
                    'label' => trim((string) ($state['hero_cta_primary_label'] ?? 'Read the work')),
                    'url' => trim((string) ($state['hero_cta_primary_url'] ?? '/blog')),
                ],
                'cta_secondary' => [
                    'label' => trim((string) ($state['hero_cta_secondary_label'] ?? 'Get in touch')),
                    'url' => trim((string) ($state['hero_cta_secondary_url'] ?? '/contact')),
                ],
            ],
        ]);

        $revalidation->revalidate(['home', 'page:home']);

        Notification::make()
            ->title('Home Hero updated')
            ->body('Hero preset and content saved, and homepage cache revalidation triggered.')
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    public function getStatusSummary(): array
    {
        $heroSection = $this->findOrCreateHeroSection();
        $config = is_array($heroSection->config) ? $heroSection->config : [];
        $preset = (string) ($config['preset'] ?? 'editorial-glass');
        $presetLabel = ucwords(str_replace('-', ' ', $preset));

        $heroImageId = $config['hero_image_media_id'] ?? null;
        $customMedia = is_numeric($heroImageId) ? Media::query()->find((int) $heroImageId) : null;
        $fallbackPortrait = $customMedia ? null : Profile::query()->with('portrait')->first()?->portrait;
        $previewMedia = $customMedia ?? $fallbackPortrait;

        $imageSourceLabel = match (true) {
            $customMedia !== null => 'Custom Hero Image',
            $fallbackPortrait !== null => 'Profile Portrait',
            default => 'Not Set',
        };

        return [
            'is_enabled' => (bool) $heroSection->is_enabled,
            'preset_label' => $presetLabel,
            'headline' => (string) ($config['headline'] ?? 'KM Dhrubo'),
            'image_source' => $imageSourceLabel,
            'image_url' => $previewMedia?->url('medium') ?? $previewMedia?->url(),
            'image_mode' => ucfirst((string) ($config['hero_image_mode'] ?? 'auto')),
            'primary_cta' => (string) ($config['cta_primary']['label'] ?? 'Read the work').' → '.(string) ($config['cta_primary']['url'] ?? '/blog'),
            'secondary_cta' => (string) ($config['cta_secondary']['label'] ?? 'Get in touch').' → '.(string) ($config['cta_secondary']['url'] ?? '/contact'),
            'frontend_url' => rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/'),
            'home_page_edit_url' => PageResource::getUrl('edit', ['record' => 'home']),
        ];
    }

    private function findOrCreateHeroSection(): PageSection
    {
        $homePage = PageModel::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Home',
                'template' => 'home',
                'status' => ContentStatus::Published->value,
                'published_at' => now(),
                'is_system' => true,
                'show_in_search' => false,
            ],
        );

        $heroSection = $homePage->sections()->where('type', 'hero')->orderBy('sort_order')->first();

        if ($heroSection) {
            return $heroSection;
        }

        return $homePage->sections()->create([
            'type' => 'hero',
            'sort_order' => 0,
            'is_enabled' => true,
            'config' => [
                'preset' => 'editorial-glass',
                'headline' => 'KM Dhrubo',
                'intro' => 'Journalist, researcher, author, talk-show host and photographer.',
                'cta_primary' => ['label' => 'Read the work', 'url' => '/blog'],
                'cta_secondary' => ['label' => 'Get in touch', 'url' => '/contact'],
            ],
        ]);
    }
}
