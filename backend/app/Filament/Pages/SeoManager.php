<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\TalkShowMode;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\RedirectResource;
use App\Models\Album;
use App\Models\Page as PageModel;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\ResearchProject;
use App\Models\SeoMeta;
use App\Models\TalkShow;
use App\Services\Frontend\RevalidationClient;
use App\Services\SettingsService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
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

class SeoManager extends Page implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings & Access';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'SEO Manager';

    protected static ?string $title = 'SEO Manager';

    protected string $view = 'filament.pages.seo-manager';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('settings.manage');
    }

    public function mount(SettingsService $settings): void
    {
        $this->form->fill([
            'title_template' => (string) $settings->get('seo', 'title_template', '%s — KM Dhrubo'),
            'twitter_handle' => (string) $settings->get('seo', 'twitter_handle', ''),
            'default_description' => (string) $settings->get('seo', 'default_description', ''),
            'og_image_media_id' => $settings->get('seo', 'og_image_media_id'),
            'robots_index' => (bool) $settings->get('seo', 'robots_index', true),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Global SEO & Social Defaults')
                    ->description('Site-wide title pattern, fallback meta description, OpenGraph image, and search engine indexing policy.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_template')
                            ->label('Title Template')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('%s — KM Dhrubo')
                            ->helperText('Use %s where the page or article title should appear.'),
                        TextInput::make('twitter_handle')
                            ->label('Twitter / X Handle')
                            ->maxLength(60)
                            ->placeholder('@kmdhrubo')
                            ->helperText('Used in twitter:site and twitter:creator meta tags.'),
                        Textarea::make('default_description')
                            ->label('Default Meta Description')
                            ->rows(3)
                            ->maxLength(320)
                            ->placeholder('Independent journalism, academic research, essays, and documentary photography.')
                            ->helperText('Fallback description when a page or post has no custom meta description.')
                            ->columnSpanFull(),
                        MediaPicker::make('og_image_media_id')
                            ->label('Default OpenGraph Image')
                            ->helperText('Fallback social share image (recommended 1200×630).')
                            ->columnSpanFull(),
                        Toggle::make('robots_index')
                            ->label('Allow Search Engine Indexing (robots_index)')
                            ->helperText('Disable only on staging/preview environments to add noindex site-wide.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(SettingsService $settings, RevalidationClient $revalidation): void
    {
        $state = $this->form->getState();

        $settings->set('seo', 'title_template', trim((string) ($state['title_template'] ?? '%s — KM Dhrubo')));
        $settings->set('seo', 'twitter_handle', trim((string) ($state['twitter_handle'] ?? '')));
        $settings->set('seo', 'default_description', trim((string) ($state['default_description'] ?? '')));
        $settings->set('seo', 'og_image_media_id', is_numeric($state['og_image_media_id'] ?? null) ? (int) $state['og_image_media_id'] : null);
        $settings->set('seo', 'robots_index', (bool) ($state['robots_index'] ?? true));

        $revalidation->revalidate(['settings', 'home', 'posts', 'pages']);

        Notification::make()
            ->title('SEO settings saved')
            ->body('Global SEO defaults updated and frontend revalidation triggered.')
            ->success()
            ->send();
    }

    public function syncSitemap(RevalidationClient $revalidation): void
    {
        $revalidation->revalidate(['settings', 'home', 'posts', 'pages', 'redirects']);

        Notification::make()
            ->title('SEO & Sitemap cache synced')
            ->body('Revalidation ping sent for sitemap, settings, posts, pages, and redirects.')
            ->success()
            ->send();
    }

    public function editSeoAction(): Action
    {
        return Action::make('editSeo')
            ->label('Edit SEO')
            ->modalHeading('Edit Content SEO Meta')
            ->modalWidth('xl')
            ->fillForm(function (array $arguments): array {
                $type = (string) ($arguments['type'] ?? '');
                $id = (int) ($arguments['id'] ?? 0);

                $meta = SeoMeta::query()
                    ->where('seoable_type', $type)
                    ->where('seoable_id', $id)
                    ->first();

                return [
                    'meta_title' => $meta?->meta_title ?? '',
                    'meta_description' => $meta?->meta_description ?? '',
                    'canonical_url' => $meta?->canonical_url ?? '',
                    'og_title' => $meta?->og_title ?? '',
                    'og_description' => $meta?->og_description ?? '',
                    'twitter_card' => $meta?->twitter_card ?? 'summary_large_image',
                    'robots_index' => $meta ? (bool) $meta->robots_index : true,
                    'robots_follow' => $meta ? (bool) $meta->robots_follow : true,
                ];
            })
            ->schema([
                TextInput::make('meta_title')
                    ->label('Meta Title')
                    ->maxLength(70)
                    ->helperText('Recommended: 50–60 characters.'),
                Textarea::make('meta_description')
                    ->label('Meta Description')
                    ->rows(3)
                    ->maxLength(160)
                    ->helperText('Recommended: 120–160 characters.'),
                TextInput::make('canonical_url')
                    ->label('Canonical URL (Optional)')
                    ->maxLength(255)
                    ->placeholder('https://kmdhrubo.com/...'),
                TextInput::make('og_title')
                    ->label('OpenGraph Title (Optional)')
                    ->maxLength(100),
                Textarea::make('og_description')
                    ->label('OpenGraph Description (Optional)')
                    ->rows(2)
                    ->maxLength(200),
                Select::make('twitter_card')
                    ->label('Twitter Card')
                    ->options([
                        'summary_large_image' => 'Summary Large Image',
                        'summary' => 'Summary',
                    ])
                    ->default('summary_large_image')
                    ->required(),
                Toggle::make('robots_index')
                    ->label('Index in search engines')
                    ->default(true),
                Toggle::make('robots_follow')
                    ->label('Follow links')
                    ->default(true),
            ])
            ->action(function (array $data, array $arguments, RevalidationClient $revalidation): void {
                $type = (string) ($arguments['type'] ?? '');
                $id = (int) ($arguments['id'] ?? 0);

                if ($type === '' || $id <= 0) {
                    return;
                }

                SeoMeta::query()->updateOrCreate(
                    ['seoable_type' => $type, 'seoable_id' => $id],
                    [
                        'meta_title' => trim((string) ($data['meta_title'] ?? '')) ?: null,
                        'meta_description' => trim((string) ($data['meta_description'] ?? '')) ?: null,
                        'canonical_url' => trim((string) ($data['canonical_url'] ?? '')) ?: null,
                        'og_title' => trim((string) ($data['og_title'] ?? '')) ?: null,
                        'og_description' => trim((string) ($data['og_description'] ?? '')) ?: null,
                        'twitter_card' => (string) ($data['twitter_card'] ?? 'summary_large_image'),
                        'robots_index' => (bool) ($data['robots_index'] ?? true),
                        'robots_follow' => (bool) ($data['robots_follow'] ?? true),
                    ],
                );

                $revalidation->revalidate(['posts', 'pages', 'home']);

                Notification::make()
                    ->title('SEO Meta updated')
                    ->success()
                    ->send();
            });
    }

    /** @return array<string, mixed> */
    public function getOverview(): array
    {
        $settings = app(SettingsService::class);
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'http://localhost:3000'), '/');

        $postsCount = Post::query()->published()->count();
        $pagesCount = PageModel::query()->published()->count();
        $talkShowsCount = TalkShow::query()->published()->where('mode', TalkShowMode::Embed->value)->count();
        $researchCount = ResearchProject::query()->published()->count();
        $albumsCount = Album::query()->published()->count();
        $photosCount = Photo::query()->published()->count();

        $sitemapTotal = 8 + $postsCount + $pagesCount + $talkShowsCount + $researchCount + $albumsCount + $photosCount;
        $activeRedirects = Redirect::query()->where('is_active', true)->count();

        $posts = Post::query()
            ->with('seoMeta')
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (Post $post): array => [
                'type' => Post::class,
                'type_label' => 'Post',
                'id' => $post->id,
                'title' => $post->title,
                'slug' => '/blog/'.$post->slug,
                'meta_title' => $post->seoMeta?->meta_title,
                'meta_description' => $post->seoMeta?->meta_description,
                'robots_index' => $post->seoMeta ? (bool) $post->seoMeta->robots_index : true,
                'edit_url' => PostResource::getUrl('edit', ['record' => $post->slug]),
            ]);

        $pages = PageModel::query()
            ->with('seoMeta')
            ->orderBy('title')
            ->get()
            ->map(fn (PageModel $page): array => [
                'type' => PageModel::class,
                'type_label' => 'Page',
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug === 'home' ? '/' : '/'.$page->slug,
                'meta_title' => $page->seoMeta?->meta_title,
                'meta_description' => $page->seoMeta?->meta_description,
                'robots_index' => $page->seoMeta ? (bool) $page->seoMeta->robots_index : true,
                'edit_url' => PageResource::getUrl('edit', ['record' => $page->slug]),
            ]);

        $auditItems = $pages->concat($posts)->values()->all();
        $configuredCount = collect($auditItems)->filter(
            fn (array $item): bool => filled($item['meta_title']) && filled($item['meta_description']),
        )->count();

        return [
            'robots_index' => (bool) $settings->get('seo', 'robots_index', true),
            'sitemap_total' => $sitemapTotal,
            'active_redirects' => $activeRedirects,
            'configured_count' => $configuredCount,
            'audit_total' => count($auditItems),
            'audit_items' => $auditItems,
            'frontend_url' => $frontendUrl,
            'redirects_url' => RedirectResource::getUrl('index'),
        ];
    }
}
