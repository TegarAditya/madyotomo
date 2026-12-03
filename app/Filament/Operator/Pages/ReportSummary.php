<?php

namespace App\Filament\Operator\Pages;

use App\Filament\Admin\Pages\ReportSummary as AdminReportSummary;

class ReportSummary extends AdminReportSummary
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | \UnitEnum | null $navigationGroup = '';
}
