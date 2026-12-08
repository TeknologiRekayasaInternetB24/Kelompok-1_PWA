<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use App\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use App\Filament\Resources\ExpenseResource\Pages\EditExpense;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';
    protected static string | \UnitEnum | null $navigationGroup = 'Keuangan & Laporan';
    protected static ?string $navigationLabel = 'Pengeluaran Toko';

    // Hak akses (lihat/tambah/edit/hapus) diatur ExpensePolicy: owner & admin (kasir).

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->required()
                    ->default(now()->format('Y-m-d'))
                    ->maxDate(now())
                    ->label('Tanggal Pengeluaran'),
                Select::make('category')
                    ->options([
                        'Operasional' => 'Operasional Toko & Listrik/Air',
                        'Perawatan Alat' => 'Perawatan & Cuci/Laundry Tenda',
                        'Pembelian Aset' => 'Pengadaan Alat / Aset Baru',
                        'Gaji Staf' => 'Gaji / Upah Staf',
                        'Lainnya' => 'Pengeluaran Lainnya',
                    ])
                    ->required()
                    ->label('Kategori Pengeluaran'),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(1000000000)
                    ->prefix('Rp')
                    ->label('Nominal Biaya'),
                Textarea::make('notes')
                    ->columnSpanFull()
                    ->maxLength(1000)
                    ->label('Keterangan / Rincian'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->date('d/m/Y')
                    ->sortable()
                    ->label('Tanggal'),
                TextColumn::make('category')
                    ->badge()
                    ->searchable()
                    ->label('Kategori'),
                TextColumn::make('amount')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->label('Jumlah'),
                TextColumn::make('notes')
                    ->limit(40)
                    ->label('Keterangan'),
                TextColumn::make('creator.name')
                    ->label('Diinput Oleh'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'edit' => EditExpense::route('/{record}/edit'),
        ];
    }
}
