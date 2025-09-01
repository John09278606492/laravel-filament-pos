<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlyInventoryOverviewSheet implements FromCollection, WithHeadings, WithStyles
{
    protected $month;
    protected $year;

    public function __construct($month, $year)
    {
        $this->month = $month;
        $this->year = $year;
    }

    public function collection()
    {
        $sales = Sale::with([
            'items.product.productType',
            'items.product.unit',
            'items.product.purchaseOrderItems.purchaseOrder'
        ])->whereMonth('created_at', $this->month)
          ->whereYear('created_at', $this->year)->get();

        $inventoryData = [];
        
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $product = $item->product;
                if (!$product) continue;

                $productId = $product->id;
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

                if (!isset($inventoryData[$productId])) {
                    // Get the latest cost price for this product (most recent purchase)
                    $latestPurchase = $product->purchaseOrderItems()
                        ->whereHas('purchaseOrder', function ($q) {
                            $q->whereNotIn('status', ['draft', 'cancelled']);
                        })
                        ->orderByDesc('created_at')
                        ->first();
                    
                    $inventoryData[$productId] = [
                        'name' => $product->name,
                        'type' => ($product->productType->name ?? '') . ' (' . ($product->unit->unit_name ?? '') . ')',
                        'latest_sell' => $product->selling_price ?? 0,
                        'latest_cost' => $latestPurchase?->unit_price ?? 0,
                        'stock' => $product->stock ?? 0,
                        'sold' => 0,
                        'sales_total' => 0,
                        'cost_total' => 0,
                    ];
                }

                $inventoryData[$productId]['sold'] += $item->quantity;
                $inventoryData[$productId]['sales_total'] += $item->subtotal;
                $inventoryData[$productId]['cost_total'] += $item->quantity * $costPrice;
            }
        }

        $data = collect($inventoryData)->map(function($inv) {
            return [
                $inv['name'],
                $inv['type'],
                '₱' . number_format($inv['latest_sell'], 2),
                '₱' . number_format($inv['latest_cost'], 2),
                $inv['stock'],
                $inv['sold'],
                '₱' . number_format($inv['sales_total'], 2),
                '₱' . number_format($inv['cost_total'], 2),
                '₱' . number_format($inv['sales_total'] - $inv['cost_total'], 2)
            ];
        });

        // Add totals row
        $totals = collect($inventoryData)->reduce(function($carry, $inv) {
            $carry['stock'] += $inv['stock'];
            $carry['sold'] += $inv['sold'];
            $carry['sales_total'] += $inv['sales_total'];
            $carry['cost_total'] += $inv['cost_total'];
            $carry['gross_profit'] += $inv['sales_total'] - $inv['cost_total'];
            return $carry;
        }, ['stock' => 0, 'sold' => 0, 'sales_total' => 0, 'cost_total' => 0, 'gross_profit' => 0]);

        if ($totals) {
            $data->push([
                'TOTAL:',
                '',
                '',
                '',
                $totals['stock'],
                $totals['sold'],
                '₱' . number_format($totals['sales_total'], 2),
                '₱' . number_format($totals['cost_total'], 2),
                '₱' . number_format($totals['gross_profit'], 2)
            ]);
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Product',
            'Type',
            'Latest Selling Price',
            'Latest Cost Price',
            'Current Stock',
            'Total Units Sold',
            'Total Sales',
            'Total Cost',
            'Gross Profit'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set header row style
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-fit all columns with minimum width
        foreach(range('A','I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $sheet->getColumnDimension($col)->setWidth(15); // Minimum width
        }

        // Make the last row bold and highlighted (totals row)
        $highestRow = $sheet->getHighestRow();
        if ($highestRow > 1) {
            $sheet->getStyle("A{$highestRow}:I{$highestRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$highestRow}:I{$highestRow}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF2F2F2');
        }

        // Add borders to all data
        $highestColumn = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$highestColumn}{$highestRow}")
            ->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Center align numeric columns
        $sheet->getStyle("E1:I{$highestRow}")->getAlignment()->setHorizontal('center');

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
