<?php

namespace App\Filament\Admin\Resources\Types\Pages;

use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\Types\TypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewType extends ViewRecord
{
    protected static string $resource = TypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
