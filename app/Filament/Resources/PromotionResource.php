<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromotionResource\Pages;
use App\Models\Promotion;
use App\Rules\SafeLink;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationGroup = 'Inventaris & Toko';
    protected static ?string $navigationLabel = 'Banner Promo & Iklan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Iklan & Banner Promo')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->label('Judul Promo')
                            ->placeholder('Contoh: Promo Akhir Pekan Hemat 20%'),
                        Forms\Components\TextInput::make('subtitle')
                            ->label('Sub-judul / Keterangan Singkat')
                            ->placeholder('Contoh: Sewa 3 hari gratis 1 hari untuk paket keluarga'),
                        Forms\Components\TextInput::make('badge')
                            ->label('Label Badge')
                            ->placeholder('Contoh: PROMO SPESIAL / BUNDLE HEMAT'),
                        Forms\Components\FileUpload::make('image_path')
                            // Bukan ->image(): itu menerima image/* termasuk SVG, yang bisa
                            // menjalankan script dari disk public (OWASP A03).
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->disk('public')
                            ->directory('promotions')
                            ->visibility('public')
                            ->label('Unggah Gambar Banner Iklan')
                            ->helperText('JPG, PNG, atau WebP, maksimal 2 MB.'),
                        Forms\Components\TextInput::make('button_text')
                            ->default('Lihat Promo Sekarang')
                            ->label('Teks Tombol Aksi'),
                        Forms\Components\TextInput::make('button_url')
                            ->default('/paket')
                            ->maxLength(255)
                            ->rule(new SafeLink)
                            ->label('Link Tujuan Tombol'),
                        Forms\Components\TextInput::make('order_position')
                            ->numeric()
                            ->default(0)
                            ->label('Urutan Tampil (0 = Paling Awal)'),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif / Ditampilkan'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->disk('public')
                    ->label('Banner'),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->label('Judul Promo'),
                Tables\Columns\TextColumn::make('badge')
                    ->badge()
                    ->label('Label'),
                Tables\Columns\TextColumn::make('button_url')
                    ->label('Tujuan Link'),
                Tables\Columns\TextColumn::make('order_position')
                    ->sortable()
                    ->label('Urutan'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
            ])
            ->defaultSort('order_position', 'asc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPromotions::route('/'),
            'create' => Pages\CreatePromotion::route('/create'),
            'edit' => Pages\EditPromotion::route('/{record}/edit'),
        ];
    }
}
