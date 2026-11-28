<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\HeroDefaults;
use App\Rules\SafeLink;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Pengaturan Sistem';
    protected static ?string $navigationLabel = 'Konfigurasi Toko & Hero';
    protected static ?string $title = 'Pengaturan Toko, Hero Section & Rekening';

    protected static string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    // RBAC: Hanya Owner yang dapat mengakses konfigurasi toko & hero (Admin dilarang)
    public static function canAccess(): bool
    {
        return Auth::check() && Auth::user()->hasRole('owner');
    }

    public function mount(): void
    {
        if (!Auth::user()->hasRole('owner')) {
            abort(403, 'Akses terbatas hanya untuk Owner.');
        }

        $this->form->fill([
            'store_name' => Setting::get('store_name'),
            'store_address' => Setting::get('store_address'),
            'store_phone' => Setting::get('store_phone'),
            'whatsapp_number' => Setting::get('whatsapp_number'),
            'bank_info' => Setting::get('bank_info'),
            'qris_image_url' => Setting::get('qris_image_url'),
            'expire_hours' => Setting::get('expire_hours', 6),
            'terms_and_conditions' => Setting::get('terms_and_conditions'),
            'image_domains' => Setting::get('image_domains'),
            'social_instagram' => Setting::get('social_instagram'),
            'social_tiktok' => Setting::get('social_tiktok'),
            'social_facebook' => Setting::get('social_facebook'),

            // Hero Section Settings (Dikelola oleh Owner)
            'hero_badge' => Setting::get('hero_badge', HeroDefaults::BADGE),
            'hero_title' => Setting::get('hero_title', HeroDefaults::TITLE),
            'hero_subtitle' => Setting::get('hero_subtitle', HeroDefaults::SUBTITLE),
            'hero_bg_image' => Setting::get('hero_bg_image', HeroDefaults::IMAGE),
            'hero_cta_primary_text' => Setting::get('hero_cta_primary_text', 'Sewa Alat Sekarang'),
            'hero_cta_primary_url' => Setting::get('hero_cta_primary_url', '/katalog?type=rental'),
            'hero_cta_secondary_text' => Setting::get('hero_cta_secondary_text', 'Lihat Paket Bundle'),
            'hero_cta_secondary_url' => Setting::get('hero_cta_secondary_url', '/paket'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Hero Section Beranda (Layar Penuh / Full Screen)')
                    ->description('Sesuaikan teks headline, subjudul, dan background foto hero yang tampil di halaman depan website.')
                    ->schema([
                        Forms\Components\TextInput::make('hero_badge')
                            ->required()
                            ->label('Label Badge Atas')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('hero_title')
                            ->required()
                            ->label('Judul Utama Hero (Headline)')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('hero_subtitle')
                            ->rows(3)
                            ->required()
                            ->label('Deskripsi Subjudul Hero')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('hero_bg_image')
                            ->url()
                            ->label('URL Foto Latar Belakang Hero (Full Screen Image)')
                            ->helperText('Gunakan tautan gambar pemandangan gunung/outdoor beresolusi tinggi (Unsplash/CDN) minimal 1920x1080.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('hero_cta_primary_text')
                            ->required()
                            ->label('Teks Tombol Utama'),
                        Forms\Components\TextInput::make('hero_cta_primary_url')
                            ->required()
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tombol Utama'),
                        Forms\Components\TextInput::make('hero_cta_secondary_text')
                            ->required()
                            ->label('Teks Tombol Kedua'),
                        Forms\Components\TextInput::make('hero_cta_secondary_url')
                            ->required()
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tombol Kedua'),
                    ])->columns(2),

                Forms\Components\Section::make('Identitas Toko & Kontak')
                    ->schema([
                        Forms\Components\TextInput::make('store_name')
                            ->required()
                            ->label('Nama Toko'),
                        Forms\Components\TextInput::make('whatsapp_number')
                            ->required()
                            ->prefix('+')
                            ->helperText('Contoh format: 6281234567890 (tanpa tanda + atau spasi)')
                            ->label('No. WhatsApp Admin Toko'),
                        Forms\Components\TextInput::make('store_phone')
                            ->label('No. Telepon Toko'),
                        Forms\Components\TextInput::make('expire_hours')
                            ->numeric()
                            ->default(6)
                            ->suffix('Jam')
                            ->label('Batas Kedaluwarsa Booking'),
                        Forms\Components\Textarea::make('store_address')
                            ->columnSpanFull()
                            ->rows(2)
                            ->label('Alamat Fisik Toko'),
                    ])->columns(2),

                Forms\Components\Section::make('Sosial Media')
                    ->description('Tampil sebagai ikon di footer website. Kosongkan yang tidak dipakai.')
                    ->schema([
                        Forms\Components\TextInput::make('social_instagram')
                            ->label('Instagram')
                            ->placeholder('https://instagram.com/adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                        Forms\Components\TextInput::make('social_tiktok')
                            ->label('TikTok')
                            ->placeholder('https://tiktok.com/@adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                        Forms\Components\TextInput::make('social_facebook')
                            ->label('Facebook')
                            ->placeholder('https://facebook.com/adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                    ])->columns(3),

                Forms\Components\Section::make('Rekening & Pembayaran Manual')
                    ->schema([
                        Forms\Components\Textarea::make('bank_info')
                            ->rows(3)
                            ->label('Informasi Rekening Bank (BCA / Mandiri / BNI)')
                            ->helperText('Ditampilkan kepada pelanggan pada halaman checkout'),
                        Forms\Components\TextInput::make('qris_image_url')
                            ->url()
                            ->label('URL Gambar QRIS Statis Toko')
                            ->helperText('Link HTTPS gambar QR code toko'),
                    ]),

                Forms\Components\Section::make('Syarat & Ketentuan Serta Keamanan')
                    ->schema([
                        Forms\Components\TextInput::make('image_domains')
                            ->label('Allowlist Domain Foto Barang')
                            ->helperText('Daftar domain tepercaya yang diperbolehkan untuk foto produk (mencegah SSRF)'),
                        Forms\Components\Textarea::make('terms_and_conditions')
                            ->rows(8)
                            ->columnSpanFull()
                            ->label('Teks Syarat & Ketentuan Sewa (Muncul di Popup Persetujuan)'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        if (!Auth::user()->hasRole('owner')) {
            abort(403);
        }

        $state = $this->form->getState();

        foreach ($state as $key => $val) {
            Setting::set($key, $val);
        }

        Notification::make()
            ->title('Pengaturan toko & hero section berhasil disimpan!')
            ->success()
            ->send();
    }
}
