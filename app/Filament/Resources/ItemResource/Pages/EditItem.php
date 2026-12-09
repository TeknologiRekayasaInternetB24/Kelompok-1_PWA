<?php

namespace App\Filament\Resources\ItemResource\Pages;

use App\Filament\DeleteApproval;
use App\Filament\Resources\ItemResource;
use App\Support\ImageField;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        ImageField::resolveUrl($data, 'image_url');

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return DeleteApproval::actions();
    }
}
