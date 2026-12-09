<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use App\Filament\Resources\PromotionResource\Pages\ListPromotions;
use App\Filament\Resources\PromotionResource\Pages\CreatePromotion;
use App\Filament\Resources\PromotionResource\Pages\EditPromotion;
use App\Filament\Resources\PromotionResource\Pages;
use App\Filament\DeleteApproval;
use App\Models\Promotion;
use App\Rules\SafeLink;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';
    protected static string | \UnitEnum | null $navigationGroup = 'Inventaris & Toko';
    public static function getNavigationBadge(): ?string
    {
        return DeleteApproval::badge(Promotion::class);
    }

    protected static ?string $navigationLabel = 'Banner Promo & Iklan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Iklan & Banner Promo')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->label('Judul Promo')
                            ->placeholder('Contoh: Promo Akhir Pekan Hemat 20%'),
                        TextInput::make('subtitle')
                            ->label('Sub-judul / Keterangan Singkat')
                            ->placeholder('Contoh: Sewa 3 hari gratis 1 hari untuk paket keluarga'),
                        TextInput::make('badge')
                            ->label('Label Badge')
                            ->placeholder('Contoh: PROMO SPESIAL / BUNDLE HEMAT'),
                        FileUpload::make('image_path')
                            // Bukan ->image(): itu menerima image/* termasuk SVG, yang bisa
                            // menjalankan script dari disk public (OWASP A03).
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->disk('public')
                            ->directory('promotions')
                            ->visibility('public')
                            ->fetchFileInformation(false)
                            ->imagePreviewHeight('160')
                            ->label('Unggah Gambar Banner Iklan')
                            ->helperText('JPG, PNG, atau WebP, maksimal 2 MB.'),
                        TextInput::make('button_text')
                            ->default('Lihat Promo Sekarang')
                            ->label('Teks Tombol Aksi'),
                        TextInput::make('button_url')
                            ->default('/paket')
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tujuan Tombol'),
                        TextInput::make('order_position')
                            ->numeric()
                            ->default(0)
                            ->label('Urutan Tampil (0 = Paling Awal)'),
                        Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif / Ditampilkan'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->disk('public')
                    ->label('Banner'),
                TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->label('Judul Promo'),
                TextColumn::make('badge')
                    ->badge()
                    ->label('Label'),
                TextColumn::make('button_url')
                    ->label('Tujuan Link'),
                TextColumn::make('order_position')
                    ->sortable()
                    ->label('Urutan'),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
                DeleteApproval::column(),
            ])
            ->defaultSort('order_position', 'asc')
            ->filters([
                DeleteApproval::filter(),
            ])
            ->recordActions([
                EditAction::make(),
                ...DeleteApproval::actions(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotions::route('/'),
            'create' => CreatePromotion::route('/create'),
            'edit' => EditPromotion::route('/{record}/edit'),
        ];
    }
}
