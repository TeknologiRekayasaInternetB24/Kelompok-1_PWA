<?php

namespace App\Filament\Widgets;

use Filament\Tables\Columns\TextColumn;
use App\Models\SiteVisit;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class VisitorOriginWidget extends BaseWidget
{
    protected static ?int $sort = 7;

    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->can('lihat laporan') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SiteVisit::query()->latest('id')
            )
            ->heading('Kunjungan terbaru')
            ->columns([
                TextColumn::make('date')
                    ->date('d/m/Y')
                    ->label('Tanggal'),
                TextColumn::make('referrer')
                    ->placeholder('Langsung')
                    ->label('Asal'),
                TextColumn::make('path')
                    ->formatStateUsing(fn ($state) => '/' . ltrim($state, '/'))
                    ->label('Halaman'),
                TextColumn::make('device')
                    ->placeholder('—')
                    ->label('Perangkat'),
                TextColumn::make('city')
                    ->placeholder('—')
                    ->label('Perkiraan kota'),
                TextColumn::make('created_at')
                    ->time('H:i:s')
                    ->label('Jam'),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
