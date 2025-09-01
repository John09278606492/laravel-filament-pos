<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomRangeProductBreakdownSheet implements FromCollection, WithHeadings, WithStyles
{
    protected $startDate;
    protected $endDate;

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        $sales = Sale::with([
            'items.product.productType',
            'items.product.unit'
        ])->whereBetween('created_at', [$this->startDate . ' 00:00:00', $this->endDate . ' 23:59:59'])->get();

        $productBreakdown = [];
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $productId = $item->product_id;
                $productName = $item->product->name ?? 'Unknown';
                $productType = $item->product->productType->name ?? '';
                $unit = $item->product->unit->unit_name ?? '';
                
                if (!isset($productBreakdown[$productId])) {
                    $productBreakdown[$productId] = [
                        'name' => $productName,
                        'type' => '(' . trim($productType ?? '') . ', ' . trim($unit ?? '') . ')',
                        'quantity' => 0,
                        'amount' => 0,
                    ];
                }
                $productBreakdown[$productId]['quantity'] += $item->quantity;
                $productBreakdown[$productId]['amount'] += $item->subtotal;
            }
        }

        return collect($productBreakdown)->map(function($product) {
            return [
                $product['name'],
                $product['type'],
                $product['quantity'],
                '₱' . number_format($product['amount'], 2)
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Product',
            'Type',
            'Total Quantity Sold',
            'Total Sales Amount'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set header row style
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-fit all columns with minimum width
        foreach(range('A','D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $sheet->getColumnDimension($col)->setWidth(15); // Minimum width
        }

        // Add borders to all data
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle("A1:D{$highestRow}")
            ->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Center align numeric columns
        $sheet->getStyle("C1:D{$highestRow}")->getAlignment()->setHorizontal('center');

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
