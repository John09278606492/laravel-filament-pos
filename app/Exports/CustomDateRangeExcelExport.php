<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CustomDateRangeExcelExport implements WithMultipleSheets
{
    use Exportable;

    protected $startDate;
    protected $endDate;

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function sheets(): array
    {
        return [
            'Summary' => new CustomRangeSummarySheet($this->startDate, $this->endDate),
            'Product Breakdown' => new CustomRangeProductBreakdownSheet($this->startDate, $this->endDate),
            'Daily Sales' => new CustomRangeDailySalesSheet($this->startDate, $this->endDate),
            'Inventory Overview' => new CustomRangeInventoryOverviewSheet($this->startDate, $this->endDate),
            'Sales Details' => new CustomRangeSalesDetailsSheet($this->startDate, $this->endDate),
        ];
    }
}
