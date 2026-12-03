<?php

namespace App\Filament\Admin\Resources\Semesters\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Semesters\SemesterResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSemesters extends ManageRecords
{
    protected static string $resource = SemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
