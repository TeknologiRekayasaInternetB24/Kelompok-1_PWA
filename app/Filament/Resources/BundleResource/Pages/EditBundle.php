<?php

namespace App\Filament\Resources\BundleResource\Pages;

use App\Filament\DeleteApproval;
use App\Filament\Resources\BundleResource;
use App\Support\ImageField;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBundle extends EditRecord
{
    protected static string $resource = BundleResource::class;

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
