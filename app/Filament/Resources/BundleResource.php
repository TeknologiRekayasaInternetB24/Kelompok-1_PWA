<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BundleResource\Pages;
use App\Models\Bundle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BundleResource extends Resource
{
    protected static ?string $model = Bundle::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';
    protected static ?string $navigationGroup = 'Inventaris & Toko';
    protected static ?string $navigationLabel = 'Paket Bundle';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Paket Bundle')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->label('Nama Paket')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Tarif Paket per Hari'),
                        Forms\Components\TextInput::make('image_url')
                            ->url()
                            ->label('URL Foto Paket (Link Eksternal)')
                            ->maxLength(2048),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif'),
                        Forms\Components\Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(3)
                            ->label('Deskripsi Paket'),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Alat dalam Paket')
                    ->schema([
                        Forms\Components\Repeater::make('bundleItems')
                            ->relationship('bundleItems')
                            ->schema([
                                Forms\Components\Select::make('item_id')
                                    ->relationship('item', 'name', fn ($query) => $query->where('type', 'rental'))
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->label('Pilih Alat Rental'),
                                Forms\Components\TextInput::make('qty')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required()
                                    ->label('Jumlah (Unit)'),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->label('Item Komponen Paket'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('Foto')
                    ->circular(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->label('Nama Paket'),
                Tables\Columns\TextColumn::make('price')
                    ->money('IDR')
                    ->sortable()
                    ->label('Tarif per Hari'),
                Tables\Columns\TextColumn::make('bundle_items_count')
                    ->counts('bundleItems')
                    ->label('Jumlah Jenis Alat'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBundles::route('/'),
            'create' => Pages\CreateBundle::route('/create'),
            'edit' => Pages\EditBundle::route('/{record}/edit'),
        ];
    }
}
