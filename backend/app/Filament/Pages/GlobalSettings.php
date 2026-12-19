<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\SettingsService;
use Filament\Forms\Components\TagsInput;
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

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration';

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
            'site_name' => $settings->get('general', 'site_name', 'KM Dhrubo'),
            'tagline' => $settings->get('general', 'tagline', ''),
            'timezone' => $settings->get('general', 'timezone', 'Asia/Dhaka'),
            'title_template' => $settings->get('seo', 'title_template', '%s — KM Dhrubo'),
            'default_description' => $settings->get('seo', 'default_description', ''),
            'public_email' => $settings->get('contact', 'public_email', ''),
            'contact_categories' => $settings->get('contact', 'categories', []),
            'feature_newsletter' => (bool) $settings->get('features', 'newsletter', true),
            'feature_search' => (bool) $settings->get('features', 'search', true),
            'analytics_enabled' => (bool) $settings->get('analytics', 'enabled', true),
            'analytics_respect_dnt' => (bool) $settings->get('analytics', 'respect_dnt', true),
            'analytics_retention_days' => (int) $settings->get('analytics', 'retention_days', 180),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('General')
                    ->schema([
                        TextInput::make('site_name')->label('Site Name')->required()->maxLength(120),
                        TextInput::make('tagline')->label('Tagline')->maxLength(255),
                        TextInput::make('timezone')->label('Display Timezone')->required()->maxLength(60),
                    ]),
                Section::make('SEO Defaults')
                    ->schema([
                        TextInput::make('title_template')->label('Title Template')->required()->maxLength(120),
                        TextInput::make('default_description')->label('Default Meta Description')->maxLength(170),
                    ]),
                Section::make('Contact & Features')
                    ->schema([
                        TextInput::make('public_email')->label('Public Contact Email')->email()->maxLength(191),
                        TagsInput::make('contact_categories')->label('Contact Categories'),
                        Toggle::make('feature_newsletter')->label('Enable Newsletter'),
                        Toggle::make('feature_search')->label('Enable Search'),
                    ]),
                Section::make('Analytics & Privacy')
                    ->schema([
                        Toggle::make('analytics_enabled')->label('Enable First-Party Analytics'),
                        Toggle::make('analytics_respect_dnt')->label('Respect Do Not Track / GPC'),
                        TextInput::make('analytics_retention_days')->label('Raw Event Retention (Days)')->numeric()->minValue(7)->maxValue(730),
                    ]),
            ]);
    }

    public function save(SettingsService $settings): void
    {
        $state = $this->form->getState();

        $settings->set('general', 'site_name', $state['site_name']);
        $settings->set('general', 'tagline', $state['tagline']);
        $settings->set('general', 'timezone', $state['timezone']);
        $settings->set('seo', 'title_template', $state['title_template']);
        $settings->set('seo', 'default_description', $state['default_description']);
        $settings->set('contact', 'public_email', $state['public_email']);
        $settings->set('contact', 'categories', $state['contact_categories']);
        $settings->set('features', 'newsletter', (bool) $state['feature_newsletter']);
        $settings->set('features', 'search', (bool) $state['feature_search']);
        $settings->set('analytics', 'enabled', (bool) $state['analytics_enabled']);
        $settings->set('analytics', 'respect_dnt', (bool) $state['analytics_respect_dnt']);
        $settings->set('analytics', 'retention_days', (int) $state['analytics_retention_days']);

        Notification::make()->title('Settings saved')->success()->send();
    }
}
