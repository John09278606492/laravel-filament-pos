<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class YearlySummarySheet implements FromCollection, WithHeadings, WithStyles
{
    protected $year;

    public function __construct($year)
    {
        $this->year = $year;
    }

    public function collection()
    {
        // Get sales data for the year
        $sales = Sale::with([
            'items.product.productType',
            'items.product.unit',
            'items.product.purchaseOrderItems.purchaseOrder'
        ])->whereYear('created_at', $this->year)->get();

        // Calculate accurate cost of goods using same logic as yearly.blade.php
        $totalCostOfGoods = 0;
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $product = $item->product;
                if (!$product) continue;

                $saleDate = $sale->created_at;

                // Get the most recent purchase before the sale date
                $purchaseItem = $product->purchaseOrderItems()
                    ->whereHas('purchaseOrder', function ($q) {
                        $q->whereNotIn('status', ['draft', 'cancelled']);
                    })
                    ->whereDate('created_at', '<=', $saleDate)
                    ->orderByDesc('created_at')
                    ->first();

                $costPrice = $purchaseItem?->unit_price ?? 0;
                $totalCostOfGoods += $item->quantity * $costPrice;
            }
        }

        // Calculate totals
        $totals = [
            'total_sales' => $sales->count(),
            'total_revenue' => $sales->sum('total'),
            'total_cost_of_goods' => $totalCostOfGoods,
            'gross_profit' => $sales->sum('total') - $totalCostOfGoods,
            'total_tax' => $sales->sum('tax'),
            'total_discount' => $sales->sum('discount'),
            'total_cash' => $sales->where('payment_method', 'Cash')->sum('total'),
            'total_credit' => $sales->where('payment_method', 'Credit')->sum('total'),
        ];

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

        // Add month names
        foreach ($monthlySales as $monthlySale) {
            $monthlySale->month_name = date('F', mktime(0, 0, 0, $monthlySale->month, 1));
        }

        // Get payment method breakdown
        $paymentMethods = Sale::whereYear('created_at', $this->year)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get();

        $data = collect();

        // Add header
        $data->push(['Yearly Sales Report - ' . $this->year]);
        $data->push(['Generated on: ' . now()->format('F j, Y, g:i a')]);
        $data->push(['']); // Empty row

        // Annual Summary
        $data->push(['ANNUAL SUMMARY']);
        $data->push(['Total Sales:', $totals['total_sales']]);
        $data->push(['Total Revenue:', '₱' . number_format($totals['total_revenue'], 2)]);
        $data->push(['Total Cost of Goods:', '₱' . number_format($totals['total_cost_of_goods'], 2)]);
        $data->push(['Gross Profit:', '₱' . number_format($totals['gross_profit'], 2)]);
        $data->push(['Total Tax:', '₱' . number_format($totals['total_tax'], 2)]);
        $data->push(['Total Discount:', '₱' . number_format($totals['total_discount'], 2)]);
        $data->push(['Total Cash on Hand:', '₱' . number_format($totals['total_cash'], 2)]);
        $data->push(['Total Receivables:', '₱' . number_format($totals['total_credit'], 2)]);
        $data->push(['']); // Empty row

        // Monthly Sales
        $data->push(['MONTHLY SALES']);
        $data->push(['Month', 'Number of Sales', 'Total Amount']);
        foreach ($monthlySales as $monthly) {
            $data->push([
                $monthly->month_name,
                $monthly->count,
                '₱' . number_format($monthly->total_amount, 2)
            ]);
        }
        $data->push(['']); // Empty row

        // Payment Method Breakdown
        $data->push(['PAYMENT METHOD BREAKDOWN']);
        $data->push(['Payment Method', 'Number of Sales', 'Total Amount']);
        foreach ($paymentMethods as $method) {
            $data->push([
                $method->payment_method,
                $method->count,
                '₱' . number_format($method->total_amount, 2)
            ]);
        }

        return $data;
    }

    public function headings(): array
    {
        return [];
    }

    public function styles(Worksheet $sheet)
    {
        // Auto-fit all columns
        $highestColumn = $sheet->getHighestColumn();
        $columnRange = range('A', $highestColumn);
        foreach($columnRange as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $sheet->getColumnDimension($col)->setWidth(20); // Minimum width
        }

        // Style the main header
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Style section headers
        $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(14);
        
        // Find and style other section headers (Monthly Sales, Payment Method Breakdown)
        $highestRow = $sheet->getHighestRow();
        for ($row = 1; $row <= $highestRow; $row++) {
            $cellValue = $sheet->getCell("A{$row}")->getValue();
            if (in_array($cellValue, ['MONTHLY SALES', 'PAYMENT METHOD BREAKDOWN'])) {
                $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle("A{$row}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE0E0E0');
            }
            
            // Style table headers
            if (in_array($cellValue, ['Month', 'Payment Method'])) {
                $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
                $sheet->getStyle("A{$row}:C{$row}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF0F0F0');
            }
        }

        return [
            1 => ['font' => ['bold' => true, 'size' => 16]],
            4 => ['font' => ['bold' => true, 'size' => 14]],
        ];
    }
}
