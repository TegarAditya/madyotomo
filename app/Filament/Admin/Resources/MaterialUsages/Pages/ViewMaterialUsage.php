<?php

namespace App\Filament\Admin\Resources\MaterialUsages\Pages;

use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\MaterialUsages\MaterialUsageResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMaterialUsage extends ViewRecord
{
    protected static string $resource = MaterialUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
