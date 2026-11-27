<?php

namespace App\Filament\Widgets;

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
        return Auth::check() && Auth::user()->hasRole('owner');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SiteVisit::query()->latest('id')
            )
            ->heading('Kunjungan terbaru')
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->date('d/m/Y')
                    ->label('Tanggal'),
                Tables\Columns\TextColumn::make('referrer')
                    ->placeholder('Langsung')
                    ->label('Asal'),
                Tables\Columns\TextColumn::make('path')
                    ->formatStateUsing(fn ($state) => '/' . ltrim($state, '/'))
                    ->label('Halaman'),
                Tables\Columns\TextColumn::make('device')
                    ->placeholder('—')
                    ->label('Perangkat'),
                Tables\Columns\TextColumn::make('city')
                    ->placeholder('—')
                    ->label('Perkiraan kota'),
                Tables\Columns\TextColumn::make('created_at')
                    ->time('H:i:s')
                    ->label('Jam'),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
