<?php

namespace App\Exports;

use App\Exports\Sheets\AuditReportSheet;
use App\Exports\Sheets\ConsumptionTariffSheet;
use App\Exports\Sheets\ExecutiveSummarySheet;
use App\Exports\Sheets\PurchasesProfitSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class BillReportExport implements WithMultipleSheets
{
    public function __construct(protected array $reportData)
    {
    }

    public function sheets(): array
    {
        return [
            new ExecutiveSummarySheet($this->reportData),
            new AuditReportSheet($this->reportData),
            new ConsumptionTariffSheet($this->reportData),
            new PurchasesProfitSheet($this->reportData),
        ];
    }
}
