<?php

namespace App\Providers\Filament;

use Filament\Support\Enums\Width;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Support\Colors\Color;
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
    /** Skala hijau zaitun Adzra (sama dengan adzra-* di tailwind.config.js), dipetakan ke 11 langkah Filament. */
    private const GREEN = [
        50 => '#E6EBCD',
        100 => '#C5D89D',
        200 => '#9CAB84',
        300 => '#89986D',
        400 => '#6E7C52',
        500 => '#5F6B47',
        600 => '#4A5638',
        700 => '#3A4530',
        800 => '#2F3A24',
        900 => '#151A0F',
        950 => '#151A0F',
    ];

    /**
     * Netral abu-abu dengan sedikit rona hijau (bukan skala hijau penuh), supaya
     * teks, garis, dan permukaan tidak ikut berwarna dan hijau Adzra tetap
     * menonjol sebagai aksen. Ujung terang = #F5F6F1 untuk latar, sama dengan --bg situs.
     * Kontras: 500 = 5,7:1 di putih (teks kecil), 400 = 3,5:1 (ikon).
     */
    private const NEUTRAL = [
        50 => '#F5F6F1',
        100 => '#EEEFEA',
        200 => '#E1E4DF',
        300 => '#C9CEC8',
        400 => '#828B85',
        500 => '#606963',
        600 => '#525A55',
        700 => '#3D4540',
        800 => '#262D29',
        900 => '#18201B',
        950 => '#0E1411',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // Tanpa ->login(): staf masuk lewat /login toko (satu halaman login).
            // Tamu yang membuka /admin otomatis diarahkan ke route('login').
            ->brandName('Adzra Camping')
            ->brandLogo(asset('images/brand/wordmark.png'))
            ->darkModeBrandLogo(asset('images/brand/wordmark-light.png'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('images/brand/favicon-32.png'))
            ->font('Nunito')
            ->viteTheme('resources/css/filament/admin/theme.css', 'build-admin')
            // Hijau Adzra = merek & aksi utama. Status punya warna sendiri, selalu
            // dengan ikon + teks: kuning menunggu, biru info/terjadwal, merah masalah.
            ->colors([
                'primary' => self::GREEN,
                'success' => self::GREEN,
                'info' => Color::Sky,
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
            ->maxContentWidth(Width::Full)
            // Rupiah format Indonesia (Rp 100.000,00), bukan IDR 100,000.00.
            ->bootUsing(function (): void {
                Table::configureUsing(fn (Table $table) => $table->defaultCurrency('IDR')->defaultNumberLocale('id'));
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
