<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor';

    public function getSubheading(): ?string
    {
        return now()->locale('id')->isoFormat('dddd, D MMMM YYYY');
    }
}
