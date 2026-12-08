<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use App\Filament\Resources\PromoCodeResource\Pages\ListPromoCodes;
use App\Filament\Resources\PromoCodeResource\Pages\CreatePromoCode;
use App\Filament\Resources\PromoCodeResource\Pages\EditPromoCode;
use App\Filament\Resources\PromoCodeResource\Pages;
use App\Models\PromoCode;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/** Kode voucher — divalidasi server saat dipakai (pengganti kode promo hard-coded). */
class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-ticket';

    protected static string | \UnitEnum | null $navigationGroup = 'Inventaris & Toko';

    protected static ?string $navigationLabel = 'Kode Voucher';

    public static function canViewAny(): bool
    {
        return Auth::user()?->can('kelola kode promo') ?? false;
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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('code')
                    ->required()
                    ->maxLength(32)
                    ->regex('/^[A-Za-z0-9_-]+$/')
                    ->unique(ignoreRecord: true)
                    ->label('Kode'),
                TextInput::make('description')->maxLength(255)->label('Keterangan (tampil ke pelanggan)'),
                Select::make('type')
                    ->options(['fixed' => 'Potongan Rupiah', 'percent' => 'Persen (%)'])
                    ->required()
                    ->live()
                    ->label('Jenis'),
                TextInput::make('value')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn (Get $get) => $get('type') === 'percent' ? 100 : null)
                    ->label('Nilai'),
                TextInput::make('max_discount')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->visible(fn (Get $get) => $get('type') === 'percent')
                    ->label('Maksimal Potongan'),
                TextInput::make('min_subtotal')->numeric()->minValue(0)->default(0)->prefix('Rp')->label('Minimal Belanja'),
                TextInput::make('usage_limit')->numeric()->minValue(1)->label('Kuota Pemakaian (kosong = tanpa batas)'),
                DateTimePicker::make('starts_at')->label('Berlaku Mulai'),
                DateTimePicker::make('ends_at')->after('starts_at')->label('Berlaku Sampai'),
                Toggle::make('is_active')->default(true)->label('Aktif'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->fontFamily('mono')->weight('bold')->searchable()->label('Kode'),
                TextColumn::make('type')->formatStateUsing(fn ($state, PromoCode $r) => $r->label())->label('Potongan'),
                TextColumn::make('used_count')
                    ->formatStateUsing(fn ($state, PromoCode $r) => $state.' / '.($r->usage_limit ?? '∞'))
                    ->label('Terpakai'),
                TextColumn::make('ends_at')->dateTime('d/m/Y H:i')->placeholder('-')->label('Berakhir'),
                IconColumn::make('is_active')->boolean()->label('Aktif'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromoCodes::route('/'),
            'create' => CreatePromoCode::route('/create'),
            'edit' => EditPromoCode::route('/{record}/edit'),
        ];
    }
}
