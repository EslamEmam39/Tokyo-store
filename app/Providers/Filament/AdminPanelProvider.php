<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\StoreSettings\StoreSetting;
use Filafly\Themes\Brisk\BriskTheme;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Support\Facades\Storage;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(fn (): string => StoreSetting::find(1)?->getTranslation('name', app()->getLocale()) ?: 'TOKYO')
            ->brandLogo(function () {
                $settings = StoreSetting::find(1);

                return view('filament.brand', [
                    'name' => $settings?->getTranslation('name', app()->getLocale()) ?: 'TOKYO',
                    'logo' => $settings?->logo ? Storage::disk('public')->url($settings->logo) : null,
                ]);
            })
            ->brandLogoHeight('2.5rem')
            ->favicon(function (): string {
                $favicon = StoreSetting::find(1)?->favicon;

                return $favicon ? Storage::disk('public')->url($favicon) : asset('images/storefront/logo.svg');
            })
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->plugin(BriskTheme::make())
            ->colors([
                'primary' => Color::Amber,
            ])
            ->navigationGroups(['Orders', 'Shop', 'Catalog', 'Shipping', 'Customer Feedback', 'Storefront', 'Settings'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureUserIsAdmin::class,
            ], isPersistent: true);
    }
}
