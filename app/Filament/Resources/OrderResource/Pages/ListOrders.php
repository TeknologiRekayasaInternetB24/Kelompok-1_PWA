<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Transaksi walk-in')
                ->icon('heroicon-m-building-storefront'),
        ];
    }

    /** Online dan walk-in punya alur berbeda (PRD §4.1 vs §4.4 B), jadi dipisah per tab. */
    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'online' => Tab::make('Online')
                ->icon('heroicon-m-globe-alt')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('source', 'online')),
            'walkin' => Tab::make('Walk-in')
                ->icon('heroicon-m-building-storefront')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('source', 'walkin')),
        ];
    }
}
