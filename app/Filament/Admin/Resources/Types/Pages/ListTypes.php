<?php

namespace App\Filament\Admin\Resources\Types\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\Types\TypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTypes extends ListRecords
{
    protected static string $resource = TypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
