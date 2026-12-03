<?php

namespace App\Filament\Admin\Resources\EducationLevels\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\EducationLevels\EducationLevelResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageEducationLevels extends ManageRecords
{
    protected static string $resource = EducationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
