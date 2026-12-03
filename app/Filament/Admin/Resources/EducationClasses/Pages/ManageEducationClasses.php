<?php

namespace App\Filament\Admin\Resources\EducationClasses\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\EducationClasses\EducationClassResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageEducationClasses extends ManageRecords
{
    protected static string $resource = EducationClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
