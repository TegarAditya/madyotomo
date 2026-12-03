<?php

namespace App\Filament\Admin\Resources\InvoiceReports\Pages;

use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use App\Filament\Admin\Resources\InvoiceReports\InvoiceReportResource;
use App\Models\Invoice;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceReport extends EditRecord
{
    protected static string $resource = InvoiceReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $start_date = $this->record->start_date;
        $end_date = $this->record->end_date;
        $customer_id = $this->record->customer_id;

        $this->record->invoices()->sync(
            Invoice::whereHas('order', function ($query) use ($start_date, $end_date, $customer_id) {
                $query->where('customer_id', $customer_id)
                    ->whereBetween('entry_date', [$start_date, $end_date]);
            })->get(), false
        );
    }
}
