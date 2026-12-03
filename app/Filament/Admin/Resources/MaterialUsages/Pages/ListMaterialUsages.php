<?php

namespace App\Filament\Admin\Resources\MaterialUsages\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\MaterialUsages\MaterialUsageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMaterialUsages extends ListRecords
{
    protected static string $resource = MaterialUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
