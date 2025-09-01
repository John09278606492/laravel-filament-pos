<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MonthlyExcelExport implements WithMultipleSheets
{
    use Exportable;

    protected $month;
    protected $year;

    public function __construct($month, $year)
    {
        $this->month = $month;
        $this->year = $year;
    }

    public function sheets(): array
    {
        return [
            'Summary' => new MonthlySummarySheet($this->month, $this->year),
            'Product Breakdown' => new MonthlyProductBreakdownSheet($this->month, $this->year),
            'Daily Sales' => new MonthlyDailySalesSheet($this->month, $this->year),
            'Inventory Overview' => new MonthlyInventoryOverviewSheet($this->month, $this->year),
            'Sales Details' => new MonthlySalesDetailsSheet($this->month, $this->year),
        ];
    }
}
