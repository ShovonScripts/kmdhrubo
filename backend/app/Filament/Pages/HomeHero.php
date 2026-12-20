<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\ContentStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page as PageModel;
use App\Models\PageSection;
use App\Services\Frontend\RevalidationClient;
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

        $heroSection->update([
            'is_enabled' => (bool) ($state['is_enabled'] ?? true),
            'config' => [
                'preset' => (string) ($state['hero_preset'] ?? 'editorial-glass'),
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

        return [
            'is_enabled' => (bool) $heroSection->is_enabled,
            'preset_label' => $presetLabel,
            'headline' => (string) ($config['headline'] ?? 'KM Dhrubo'),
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
