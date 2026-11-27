<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ItemResource\Pages;
use App\Models\Item;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Inventaris & Toko';
    protected static ?string $navigationLabel = 'Alat & Barang';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Dasar Barang')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->label('Kategori')
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->label('Nama Barang')
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->options([
                                'rental' => 'Persewaan (Rental)',
                                'sale' => 'Penjualan (Sale)',
                            ])
                            ->required()
                            ->default('rental')
                            ->label('Tipe Barang'),
                        Forms\Components\TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Tarif / Harga')
                            ->helperText('Tarif per hari untuk sewa, atau harga beli untuk barang jual'),
                        Forms\Components\TextInput::make('stock_total')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->label('Total Stok Fisik'),
                        Forms\Components\TextInput::make('image_url')
                            ->url()
                            ->label('URL Foto Barang (Link Eksternal)')
                            ->helperText('Masukkan tautan gambar HTTPS eksternal (Unsplash, Cloudinary, Imgur, dsb).')
                            ->maxLength(2048),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif / Ditampilkan'),
                        Forms\Components\Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(4)
                            ->label('Deskripsi Lengkap'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl('https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=150&q=80'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->label('Nama Barang'),
                Tables\Columns\TextColumn::make('category.name')
                    ->badge()
                    ->label('Kategori'),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'rental' => 'success',
                        'sale' => 'info', // kuning khusus status "menunggu", bukan jenis barang
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state === 'rental' ? 'Sewa' : 'Jual')
                    ->label('Tipe'),
                Tables\Columns\TextColumn::make('price')
                    ->money('IDR')
                    ->sortable()
                    ->label('Harga / Tarif'),
                Tables\Columns\TextColumn::make('stock_total')
                    ->numeric()
                    ->sortable()
                    ->label('Stok Total'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'rental' => 'Sewa',
                        'sale' => 'Jual',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListItems::route('/'),
            'create' => Pages\CreateItem::route('/create'),
            'edit' => Pages\EditItem::route('/{record}/edit'),
        ];
    }
}
