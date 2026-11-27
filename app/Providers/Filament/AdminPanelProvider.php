<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Tables\Table;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Skala hijau Adzra (brief §2.1), dipetakan ke 11 langkah Filament. */
    private const GREEN = [
        50 => '#E3EFE7',
        100 => '#C2DDCD',
        200 => '#93C4A8',
        300 => '#62A67F',
        400 => '#3E8A5E',
        500 => '#2F6B49',
        600 => '#255238',
        700 => '#1B3D29',
        800 => '#12261A',
        900 => '#0A140E',
        950 => '#0A140E',
    ];

    /**
     * Netral = skala yang sama dengan cream di ujung terang, supaya latar
     * (gray-50 = #F7F4EA), kartu gelap (gray-900 = #12261A), dan latar gelap
     * (gray-950 = #0A140E) persis token brief. Penyesuaian kontras per mode
     * ada di resources/css/filament/admin/theme.css.
     */
    private const NEUTRAL = [
        50 => '#F7F4EA',
        100 => '#E3EFE7',
        200 => '#C2DDCD',
        300 => '#93C4A8',
        400 => '#62A67F',
        500 => '#3E8A5E',
        600 => '#2F6B49',
        700 => '#255238',
        800 => '#1B3D29',
        900 => '#12261A',
        950 => '#0A140E',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Adzra Camping')
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Warna dari adzra-ui-ux-brief.md. Hijau 143° untuk semua peran UI;
            // amber & merah hanya untuk status (pengecualian brief §2.5).
            ->colors([
                'primary' => self::GREEN,
                'success' => self::GREEN,
                'info' => self::GREEN,
                'gray' => self::NEUTRAL,
                'warning' => Color::Amber,
                'danger' => Color::Red,
            ])
            ->navigationGroups([
                'Transaksi & Operasional',
                'Keuangan & Laporan',
                'Inventaris & Toko',
                'Pengguna & Otoritas',
                'Pengaturan Sistem',
            ])
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(MaxWidth::Full)
            // Rupiah format Indonesia (Rp 100.000,00), bukan IDR 100,000.00.
            ->bootUsing(function (): void {
                Table::$defaultCurrency = 'IDR';
                Table::$defaultNumberLocale = 'id';
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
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
}
