<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class YearlyExcelExport implements WithMultipleSheets
{
    use Exportable;

    protected $year;

    public function __construct($year)
    {
        $this->year = $year;
    }

    public function sheets(): array
    {
        return [
            'Summary' => new YearlySummarySheet($this->year),
            'Product Breakdown' => new YearlyProductBreakdownSheet($this->year),
            'Inventory Overview' => new YearlyInventoryOverviewSheet($this->year),
            'Quarterly Performance' => new YearlyQuarterlySheet($this->year),
            'Sales Details' => new YearlySalesDetailsSheet($this->year),
        ];
    }
}