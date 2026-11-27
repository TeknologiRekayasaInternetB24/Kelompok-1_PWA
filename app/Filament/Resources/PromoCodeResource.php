<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoCodeResource\Pages;
use App\Models\PromoCode;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/** Kode voucher — divalidasi server saat dipakai (pengganti kode promo hard-coded). */
class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Inventaris & Toko';

    protected static ?string $navigationLabel = 'Kode Voucher';

    public static function canViewAny(): bool
    {
        return Auth::user()?->hasRole('owner') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(32)
                    ->regex('/^[A-Za-z0-9_-]+$/')
                    ->unique(ignoreRecord: true)
                    ->label('Kode'),
                Forms\Components\TextInput::make('description')->maxLength(255)->label('Keterangan (tampil ke pelanggan)'),
                Forms\Components\Select::make('type')
                    ->options(['fixed' => 'Potongan Rupiah', 'percent' => 'Persen (%)'])
                    ->required()
                    ->live()
                    ->label('Jenis'),
                Forms\Components\TextInput::make('value')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn (Get $get) => $get('type') === 'percent' ? 100 : null)
                    ->label('Nilai'),
                Forms\Components\TextInput::make('max_discount')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->visible(fn (Get $get) => $get('type') === 'percent')
                    ->label('Maksimal Potongan'),
                Forms\Components\TextInput::make('min_subtotal')->numeric()->minValue(0)->default(0)->prefix('Rp')->label('Minimal Belanja'),
                Forms\Components\TextInput::make('usage_limit')->numeric()->minValue(1)->label('Kuota Pemakaian (kosong = tanpa batas)'),
                Forms\Components\DateTimePicker::make('starts_at')->label('Berlaku Mulai'),
                Forms\Components\DateTimePicker::make('ends_at')->after('starts_at')->label('Berlaku Sampai'),
                Forms\Components\Toggle::make('is_active')->default(true)->label('Aktif'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->fontFamily('mono')->weight('bold')->searchable()->label('Kode'),
                Tables\Columns\TextColumn::make('type')->formatStateUsing(fn ($state, PromoCode $r) => $r->label())->label('Potongan'),
                Tables\Columns\TextColumn::make('used_count')
                    ->formatStateUsing(fn ($state, PromoCode $r) => $state.' / '.($r->usage_limit ?? '∞'))
                    ->label('Terpakai'),
                Tables\Columns\TextColumn::make('ends_at')->dateTime('d/m/Y H:i')->placeholder('-')->label('Berakhir'),
                Tables\Columns\IconColumn::make('is_active')->boolean()->label('Aktif'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPromoCodes::route('/'),
            'create' => Pages\CreatePromoCode::route('/create'),
            'edit' => Pages\EditPromoCode::route('/{record}/edit'),
        ];
    }
}
