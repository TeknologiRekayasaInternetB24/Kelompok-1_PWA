<?php

namespace App\Filament\Resources\OrderResource\Pages;

use Filament\Actions\DeleteAction;
use App\Filament\Resources\OrderResource;
use App\Services\KtpStorage;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(fn () => app(KtpStorage::class)->purge($this->record)),
        ];
    }
}
