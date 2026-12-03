<?php

namespace App\Filament\Admin\Resources\InvoiceReports\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Admin\Resources\InvoiceReports\InvoiceReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInvoiceReports extends ListRecords
{
    protected static string $resource = InvoiceReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
