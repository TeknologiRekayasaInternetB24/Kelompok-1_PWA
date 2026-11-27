<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    /** Grafik pemasukan (2 kolom) dan pengunjung (1 kolom) berdampingan di layar lebar. */
    public function getColumns(): int|string|array
    {
        return ['md' => 2, 'xl' => 3];
    }

    public function getSubheading(): ?string
    {
        return now()->locale('id')->isoFormat('dddd, D MMMM YYYY');
    }
}
