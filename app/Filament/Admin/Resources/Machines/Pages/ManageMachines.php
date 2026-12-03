<?php

namespace App\Filament\Admin\Resources\Machines\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Machines\MachineResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMachines extends ManageRecords
{
    protected static string $resource = MachineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
