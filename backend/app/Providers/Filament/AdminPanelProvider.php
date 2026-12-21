<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Widgets\ContentBreakdownChart;
use App\Filament\Widgets\DeviceAndReferrerChart;
use App\Filament\Widgets\PlatformStatsWidget;
use App\Filament\Widgets\PublishingActivityChart;
use App\Filament\Widgets\RecentContactsWidget;
use App\Filament\Widgets\VisitorsTrendChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $adminDomain = config('kmdhrubo.domains.admin');

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->when(is_string($adminDomain) && $adminDomain !== '', fn (Panel $p): Panel => $p->domain($adminDomain))
            ->brandName('KM Dhrubo')
            ->darkMode()
            ->login(Login::class)
            ->profile(isSimple: false)
            ->colors([
                'primary' => Color::Neutral,
                'gray' => Color::Neutral,
            ])
            ->navigationGroups([
                NavigationGroup::make('Content & Publishing')
                    ->collapsible(),
                NavigationGroup::make('Media & Taxonomy')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Site & Pages')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Banners')
                    ->collapsible(),
                NavigationGroup::make('Profile & Bio')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Audience & Analytics')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make('Settings & Access')
                    ->collapsible()
                    ->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                PlatformStatsWidget::class,
                VisitorsTrendChart::class,
                ContentBreakdownChart::class,
                PublishingActivityChart::class,
                DeviceAndReferrerChart::class,
                RecentContactsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn (): string => app('Illuminate\Foundation\Vite')([
                'resources/js/editor/styles/editor.css',
                'resources/css/admin-glass.css',
                'resources/js/editor/index.js',
            ])->toHtml(),
        );

        FilamentView::registerRenderHook(
            'panels::body.start',
            fn (): string => request()->routeIs('filament.admin.auth.login')
                ? view('filament.components.login-topbar')->render()
                : '',
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
            fn (): string => view('filament.components.login-masthead')->render(),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
            fn (): string => view('filament.components.login-footer')->render(),
        );

        FilamentView::registerRenderHook(
            'panels::user-menu.before',
            fn (): string => view('filament.components.theme-switch')->render(),
        );
    }
}
