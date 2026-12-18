<?php

namespace App\Providers\Filament;

use App\Support\LuckyDrawImage;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            ->brandName(fn (): string => config('promo.name'))
            // Yara's navy logo (white in dark mode), from the brand guide.
            ->brandLogo(fn (): string => LuckyDrawImage::url('logo'))
            ->darkModeBrandLogo(fn (): string => LuckyDrawImage::url('logo-white'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.png'))
            ->colors([
                // Hand-made so buttons (shade 600) are exactly Yara navy, Pantone 4154C in the brand
                // guide; Color::hex() keeps only the hue and would make them a much lighter blue.
                // 400 is the guide's light blue, used for text and links in dark mode.
                'primary' => [
                    50 => '#f2f8fd',
                    100 => '#e3eff9',
                    200 => '#c6e0f4',
                    300 => '#a5cdee',
                    400 => '#84bbe4',
                    500 => '#2a64a3',
                    600 => '#114376',
                    700 => '#0e3a68',
                    800 => '#0b2f54',
                    900 => '#092744',
                    950 => '#061b31',
                ],
            ])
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
            ]);
    }
}
