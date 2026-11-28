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
     * Netral abu-abu dengan sedikit rona hijau (bukan skala hijau penuh), supaya
     * teks, garis, dan permukaan tidak ikut berwarna dan hijau Adzra tetap
     * menonjol sebagai aksen. Ujung terang = cream brief (#F7F4EA) untuk latar.
     * Kontras: 500 = 5,7:1 di putih (teks kecil), 400 = 3,5:1 (ikon).
     */
    private const NEUTRAL = [
        50 => '#F7F4EA',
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
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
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
