<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class YearlyQuarterlySheet implements FromCollection, WithHeadings, WithStyles
{
    protected $year;

    public function __construct($year)
    {
        $this->year = $year;
    }

    public function collection()
    {
        // Get monthly sales data
        $monthlySales = Sale::whereYear('created_at', $this->year)
            ->select(
                DB::raw("CAST(strftime('%m', created_at) AS INTEGER) as month"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $quarters = [
            'Q1 (Jan-Mar)' => [1, 2, 3],
            'Q2 (Apr-Jun)' => [4, 5, 6],
            'Q3 (Jul-Sep)' => [7, 8, 9],
            'Q4 (Oct-Dec)' => [10, 11, 12]
        ];

        $quarterlyData = [];
        foreach ($quarters as $name => $months) {
            $quarterSales = $monthlySales->whereIn('month', $months);
            $quarterlyData[$name] = [
                'count' => $quarterSales->sum('count'),
                'total' => $quarterSales->sum('total_amount')
            ];
        }

        return collect($quarterlyData)->map(function($data, $quarter) {
            return [
                $quarter,
                $data['count'],
                '₱' . number_format($data['total'], 2)
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Quarter',
            'Total Sales',
            'Total Revenue'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set header row style
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-fit all columns with minimum width
        foreach(range('A','C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $sheet->getColumnDimension($col)->setWidth(18); // Minimum width
        }

        // Add borders to all data
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle("A1:C{$highestRow}")
            ->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Center align numeric columns
        $sheet->getStyle("B1:C{$highestRow}")->getAlignment()->setHorizontal('center');

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
