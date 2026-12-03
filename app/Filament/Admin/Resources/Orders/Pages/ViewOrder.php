<?php

namespace App\Filament\Admin\Resources\Orders\Pages;

use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\Orders\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
