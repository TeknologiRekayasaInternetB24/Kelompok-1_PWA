<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use App\Filament\Resources\BundleResource\Pages\ListBundles;
use App\Filament\Resources\BundleResource\Pages\CreateBundle;
use App\Filament\Resources\BundleResource\Pages\EditBundle;
use App\Filament\Resources\BundleResource\Pages;
use App\Filament\DeleteApproval;
use App\Models\Bundle;
use App\Support\ImageField;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BundleResource extends Resource
{
    protected static ?string $model = Bundle::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-squares-plus';
    protected static string | \UnitEnum | null $navigationGroup = 'Inventaris & Toko';
    public static function getNavigationBadge(): ?string
    {
        return DeleteApproval::badge(Bundle::class);
    }

    protected static ?string $navigationLabel = 'Paket Bundle';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Paket Bundle')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->label('Nama Paket')
                            ->maxLength(255),
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100000000)
                            ->prefix('Rp')
                            ->label('Tarif Paket per Hari'),
                        ImageField::make(
                            'image_url',
                            'bundles',
                            'Foto Paket',
                            'Drag & drop atau pilih JPG/PNG/WebP (maks. 3 MB). Rekomendasi rasio 4:3 atau 1:1 (mis. 800×600 px) agar pas di kartu paket dan web tetap ringan.',
                        ),
                        Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif'),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(3)
                            ->maxLength(5000)
                            ->label('Deskripsi Paket'),
                    ])->columns(2),

                Section::make('Daftar Alat dalam Paket')
                    ->schema([
                        Repeater::make('bundleItems')
                            ->relationship('bundleItems')
                            ->schema([
                                Select::make('item_id')
                                    ->relationship('item', 'name', fn ($query) => $query->where('type', 'rental'))
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->distinct()
                                    ->label('Pilih Alat Rental'),
                                TextInput::make('qty')
                                    ->integer()
                                    ->default(1)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->required()
                                    ->label('Jumlah (Unit)'),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->disabled(fn (?Bundle $record) => $record?->hasActiveOrders() ?? false)
                            ->helperText(fn (?Bundle $record) => $record?->hasActiveOrders()
                                ? 'Isi paket terkunci selama masih ada pesanan aktif. Buat paket baru bila isinya perlu diganti.'
                                : null)
                            ->label('Item Komponen Paket'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Foto')
                    ->circular()
                    ->getStateUsing(fn (Bundle $record): ?string => $record->image_url ? (str_starts_with($record->image_url, '/storage/') ? url($record->image_url) : $record->image_url) : null),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->label('Nama Paket'),
                TextColumn::make('price')
                    ->money('IDR')
                    ->sortable()
                    ->label('Tarif per Hari'),
                TextColumn::make('bundle_items_count')
                    ->counts('bundleItems')
                    ->label('Jumlah Jenis Alat'),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
                DeleteApproval::column(),
            ])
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
            'index' => ListBundles::route('/'),
            'create' => CreateBundle::route('/create'),
            'edit' => EditBundle::route('/{record}/edit'),
        ];
    }
}
