<?php

namespace App\Filament\Pages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use App\Models\Setting;
use App\Support\HeroDefaults;
use App\Support\ImageField;
use App\Rules\SafeLink;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan Sistem';
    protected static ?string $navigationLabel = 'Konfigurasi Toko & Hero';
    protected static ?string $title = 'Pengaturan Toko, Hero Section & Rekening';

    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    // RBAC: Hanya Owner yang dapat mengakses konfigurasi toko & hero (Admin dilarang)
    public static function canAccess(): bool
    {
        return Auth::user()?->can('kelola pengaturan') ?? false;
    }

    public function mount(): void
    {
        if (! Auth::user()->can('kelola pengaturan')) {
            abort(403, 'Akses terbatas hanya untuk Owner.');
        }

        $initial = [
            'store_name' => Setting::get('store_name'),
            'store_address' => Setting::get('store_address'),
            'store_phone' => Setting::get('store_phone'),
            'whatsapp_number' => Setting::get('whatsapp_number'),
            'bank_info' => Setting::get('bank_info'),
            'qris_image_url' => Setting::get('qris_image_url'),
            'expire_hours' => Setting::get('expire_hours', 6),
            'terms_and_conditions' => Setting::get('terms_and_conditions'),
            'social_instagram' => Setting::get('social_instagram'),
            'social_tiktok' => Setting::get('social_tiktok'),
            'social_facebook' => Setting::get('social_facebook'),

            // Hero Section Settings (Dikelola oleh Owner)
            'hero_title' => Setting::get('hero_title', HeroDefaults::TITLE),
            'hero_subtitle' => Setting::get('hero_subtitle', HeroDefaults::SUBTITLE),
            'hero_bg_image' => Setting::get('hero_bg_image', HeroDefaults::IMAGE),
            'hero_cta_primary_text' => Setting::get('hero_cta_primary_text', 'Sewa Alat Sekarang'),
            'hero_cta_primary_url' => Setting::get('hero_cta_primary_url', '/katalog?type=rental'),
            'hero_cta_secondary_text' => Setting::get('hero_cta_secondary_text', 'Lihat Paket Bundle'),
            'hero_cta_secondary_url' => Setting::get('hero_cta_secondary_url', '/paket'),
        ];

        $initial = ImageField::hydrateSetting($initial, 'hero_bg_image');
        $initial = ImageField::hydrateSetting($initial, 'qris_image_url');

        $this->form->fill($initial);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Hero Beranda')
                    ->description('Judul, subjudul, foto barang, dan dua tombol di bagian paling atas beranda.')
                    ->schema([
                        TextInput::make('hero_title')
                            ->required()
                            ->label('Judul Utama Hero (Headline)')
                            ->columnSpanFull(),
                        Textarea::make('hero_subtitle')
                            ->rows(3)
                            ->required()
                            ->label('Deskripsi Subjudul Hero')
                            ->columnSpanFull(),
                        ImageField::make(
                            'hero_bg_image',
                            'settings',
                            'Foto Hero',
                            'Drag & drop atau pilih JPG/PNG/WebP (maks. 3 MB). Rekomendasi lebar min. 1200 px dengan objek utama di tengah agar cocok di desktop (4:5) maupun HP.',
                            ['4:5', '16:9', '4:3'],
                        ),
                        TextInput::make('hero_cta_primary_text')
                            ->required()
                            ->label('Teks Tombol Utama'),
                        TextInput::make('hero_cta_primary_url')
                            ->required()
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tombol Utama'),
                        TextInput::make('hero_cta_secondary_text')
                            ->required()
                            ->label('Teks Tombol Kedua'),
                        TextInput::make('hero_cta_secondary_url')
                            ->required()
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tombol Kedua'),
                    ])->columns(2),

                Section::make('Identitas Toko & Kontak')
                    ->schema([
                        TextInput::make('store_name')
                            ->required()
                            ->label('Nama Toko'),
                        TextInput::make('whatsapp_number')
                            ->required()
                            ->prefix('+')
                            ->rule('regex:/^[1-9][0-9]{8,14}$/')
                            ->validationMessages(['regex' => 'Isi angka saja dengan kode negara, contoh 6281234567890.'])
                            ->helperText('Contoh format: 6281234567890 (tanpa tanda + atau spasi)')
                            ->label('No. WhatsApp Admin Toko'),
                        TextInput::make('store_phone')
                            ->label('No. Telepon Toko'),
                        TextInput::make('expire_hours')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(72)
                            ->default(6)
                            ->suffix('Jam')
                            ->label('Batas Kedaluwarsa Booking'),
                        Textarea::make('store_address')
                            ->columnSpanFull()
                            ->rows(2)
                            ->label('Alamat Fisik Toko'),
                    ])->columns(2),

                Section::make('Sosial Media')
                    ->description('Tampil sebagai ikon di footer website. Kosongkan yang tidak dipakai.')
                    ->schema([
                        TextInput::make('social_instagram')
                            ->label('Instagram')
                            ->placeholder('https://instagram.com/adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                        TextInput::make('social_tiktok')
                            ->label('TikTok')
                            ->placeholder('https://tiktok.com/@adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                        TextInput::make('social_facebook')
                            ->label('Facebook')
                            ->placeholder('https://facebook.com/adzracamping')
                            ->url()->rule('starts_with:https://')->maxLength(255),
                    ])->columns(3),

                Section::make('Rekening & Pembayaran Manual')
                    ->schema([
                        Textarea::make('bank_info')
                            ->rows(3)
                            ->label('Informasi Rekening Bank (BCA / Mandiri / BNI)')
                            ->helperText('Ditampilkan kepada pelanggan pada halaman checkout'),
                        ImageField::make(
                            'qris_image_url',
                            'settings',
                            'Gambar QRIS Statis Toko',
                            'Drag & drop atau pilih PNG/JPG/WebP (maks. 2 MB). Rekomendasi rasio 1:1 (mis. 600×600 px) agar QR code terbaca jelas.',
                            ['1:1'],
                            2048,
                        ),
                    ]),

                Section::make('Syarat & Ketentuan Serta Keamanan')
                    ->schema([
                        Textarea::make('terms_and_conditions')
                            ->rows(8)
                            ->columnSpanFull()
                            ->label('Teks Syarat & Ketentuan Sewa (Muncul di Popup Persetujuan)'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        if (! Auth::user()->can('kelola pengaturan')) {
            abort(403);
        }

        $state = $this->form->getState();
        ImageField::resolveUrl($state, 'hero_bg_image');
        ImageField::resolveUrl($state, 'qris_image_url');
        // Hanya nama isian yang berubah; nilainya (mis. rekening) tidak masuk log
        $changed = array_keys(array_filter($state, fn ($val, $key) => (string) Setting::get($key) !== (string) $val, ARRAY_FILTER_USE_BOTH));

        foreach ($state as $key => $val) {
            Setting::set($key, $val);
        }
        Log::notice('settings.updated', ['changed' => $changed]);

        Notification::make()
            ->title('Pengaturan toko & hero section berhasil disimpan!')
            ->success()
            ->send();
    }
}
