<?php

namespace App\Filament\Admin\Resources\InvoiceReports\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use App\Filament\Admin\Resources\InvoiceReports\InvoiceReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoiceReport extends ViewRecord
{
    protected static string $resource = InvoiceReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Export')
                ->color('info')
                ->action(fn ($record) => $record->getInvoiceReportDocument($record->start_date, $record->end_date)),
            EditAction::make(),
        ];
    }
}
