<?php

namespace App\Filament\Admin\Resources\Materials\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Materials\MaterialResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMaterials extends ManageRecords
{
    protected static string $resource = MaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
