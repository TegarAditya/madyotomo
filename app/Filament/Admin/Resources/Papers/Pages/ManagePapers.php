<?php

namespace App\Filament\Admin\Resources\Papers\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Papers\PaperResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePapers extends ManageRecords
{
    protected static string $resource = PaperResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
