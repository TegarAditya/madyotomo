<?php

namespace App\Filament\Admin\Resources\MaterialUsages\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use App\Filament\Admin\Resources\MaterialUsages\MaterialUsageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMaterialUsage extends EditRecord
{
    protected static string $resource = MaterialUsageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
