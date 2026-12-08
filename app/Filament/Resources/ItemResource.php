<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\ItemResource\Pages\ListItems;
use App\Filament\Resources\ItemResource\Pages\CreateItem;
use App\Filament\Resources\ItemResource\Pages\EditItem;
use App\Filament\Resources\ItemResource\Pages;
use App\Filament\DeleteApproval;
use App\Models\Item;
use App\Models\Setting;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cube';
    protected static string | \UnitEnum | null $navigationGroup = 'Inventaris & Toko';
    protected static ?string $navigationLabel = 'Alat & Barang';

    public static function getNavigationBadge(): ?string
    {
        return DeleteApproval::badge(Item::class);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar Barang')
                    ->schema([
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->label('Kategori')
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->label('Nama Barang')
                            ->maxLength(255),
                        Select::make('type')
                            ->options([
                                'rental' => 'Persewaan (Rental)',
                                'sale' => 'Penjualan (Sale)',
                            ])
                            ->required()
                            ->default('rental')
                            ->label('Tipe Barang'),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100000000)
                            ->prefix('Rp')
                            ->label('Tarif / Harga')
                            ->helperText('Tarif per hari untuk sewa, atau harga beli untuk barang jual'),
                        TextInput::make('stock_total')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10000)
                            ->default(0)
                            ->label('Total Stok Fisik'),
                        TextInput::make('image_url')
                            ->url()->rule('starts_with:https://')
                            ->label('URL Foto Barang (Link Eksternal)')
                            ->helperText('Masukkan tautan gambar HTTPS eksternal (Unsplash, Cloudinary, Imgur, dsb).')
                            ->maxLength(2048),
                        Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif / Ditampilkan'),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(4)
                            ->maxLength(5000)
                            ->label('Deskripsi Lengkap'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl('https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=150&q=80'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->label('Nama Barang'),
                TextColumn::make('category.name')
                    ->badge()
                    ->label('Kategori'),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'rental' => 'success',
                        'sale' => 'info', // kuning khusus status "menunggu", bukan jenis barang
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state === 'rental' ? 'Sewa' : 'Jual')
                    ->label('Tipe'),
                TextColumn::make('price')
                    ->money('IDR')
                    ->sortable()
                    ->label('Harga / Tarif'),
                TextColumn::make('stock_total')
                    ->numeric()
                    ->sortable()
                    ->label('Stok Total'),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
                DeleteApproval::column(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'rental' => 'Sewa',
                        'sale' => 'Jual',
                    ]),
                SelectFilter::make('category')
                    ->relationship('category', 'name'),
                DeleteApproval::filter(),
            ])
            ->recordActions([
                EditAction::make(),
                ...DeleteApproval::actions(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
