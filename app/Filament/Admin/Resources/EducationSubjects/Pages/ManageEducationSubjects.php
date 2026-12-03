<?php

namespace App\Filament\Admin\Resources\EducationSubjects\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\EducationSubjects\EducationSubjectResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageEducationSubjects extends ManageRecords
{
    protected static string $resource = EducationSubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
