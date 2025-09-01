<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomExcelExport implements FromQuery, WithHeadings, WithMapping, WithCustomStartCell, WithStyles
{
    use Exportable;

    protected $query;
    protected $summary;
    protected $reportLabel = '';
    protected $exportDate = '';

    public function __construct($query, $reportLabel = '')
    {
        $this->query = $query;
        $this->reportLabel = $reportLabel;
        $this->exportDate = now()->format('F j, Y, g:i a');
        $this->calculateSummary();
    }

    protected function calculateSummary()
    {
        $sales = $this->query->get();

        $totalCostOfGoods = $sales->sum(function ($sale) {
            return $sale->items->sum(function ($item) {
                $unit_price = $item->product?->purchaseOrderItems
                    ?->filter(fn($poItem) =>
                        $poItem->purchaseOrder?->status !== 'draft' &&
                        ($poItem->purchaseOrder?->po_number === 'MANUAL' ||
                            in_array($poItem->purchaseOrder?->status, ['completed','partially_received']))
                    )
                    ->sortByDesc('created_at')
                    ->first()?->unit_price;

                return $item->quantity * ($unit_price ?? 0);
            });
        });

        $this->summary = [
            'total_sales'       => $sales->count(),
            'total_revenue'     => $sales->sum('total'),
            'total_cost_of_goods' => $totalCostOfGoods,
            'total_tax'         => $sales->sum('tax'),
            'total_discount'    => $sales->sum('discount'),
            'total_cash'        => $sales->where('payment_method', 'Cash')->sum('total'),
            'total_credit'      => $sales->where('payment_method', 'Credit')->sum('total'),
        ];

        $this->summary['gross_profit'] = $this->summary['total_revenue'] - $this->summary['total_cost_of_goods'];
    }

    public function startCell(): string
    {
        return 'A22'; // push sales table further down after inventory overview
    }

    public function styles(Worksheet $sheet)
    {
        // --- Sales Summary Section ---
        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', 'Sales Report Summary');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', $this->reportLabel);
        $sheet->setCellValue('A3', 'Exported on:');
        $sheet->setCellValue('B3', $this->exportDate);

        $sheet->setCellValue('A5', 'Total Sales:');
        $sheet->setCellValue('B5', $this->summary['total_sales']);

        $sheet->setCellValue('A6', 'Total Revenue:');
        $sheet->setCellValue('B6', '₱' . number_format($this->summary['total_revenue'], 2));

        $sheet->setCellValue('A7', 'Total Cost of Goods:');
        $sheet->setCellValue('B7', '₱' . number_format($this->summary['total_cost_of_goods'], 2));

        $sheet->setCellValue('A8', 'Gross Profit:');
        $sheet->setCellValue('B8', '₱' . number_format($this->summary['gross_profit'], 2));

        $sheet->setCellValue('A9', 'Total Tax:');
        $sheet->setCellValue('B9', '₱' . number_format($this->summary['total_tax'], 2));

        $sheet->setCellValue('A10', 'Total Discount:');
        $sheet->setCellValue('B10', '₱' . number_format($this->summary['total_discount'], 2));

        $sheet->setCellValue('A11', 'Total Cash on Hand:');
        $sheet->setCellValue('B11', '₱' . number_format($this->summary['total_cash'], 2));

        $sheet->setCellValue('A12', 'Total Receivables:');
        $sheet->setCellValue('B12', '₱' . number_format($this->summary['total_credit'], 2));

        // --- Inventory Overview ---
        $sheet->mergeCells('A14:I14');
        $sheet->setCellValue('A14', 'Inventory Overview');
        $sheet->getStyle('A14')->getFont()->setBold(true);

        $sheet->fromArray([[
            'Product', 'Type', 'Latest Selling Price', 'Latest Cost Price',
            'Current Stock', 'Total Units Sold', 'Total Sales', 'Total Cost', 'Gross Profit'
        ]], null, 'A15', true);
        $sheet->getStyle('A15:I15')->getFont()->setBold(true);

        $products = Product::with(['productType', 'purchaseOrderItems.purchaseOrder', 'saleItems'])->get();
        $row = 16;

        $totalUnitsSoldAll = 0;
        $totalSalesAll     = 0;
        $totalCostAll      = 0;
        $totalGrossAll     = 0;

        foreach ($products as $product) {
            $latestCost = $product->purchaseOrderItems
                ->filter(fn($poItem) =>
                    $poItem->purchaseOrder?->status !== 'draft' &&
                    ($poItem->purchaseOrder?->po_number === 'MANUAL' ||
                        in_array($poItem->purchaseOrder?->status, ['completed','partially_received']))
                )
                ->sortByDesc('created_at')
                ->first()?->unit_price ?? 0;

            $latestSelling = $product->selling_price ?? 0;
            $stock         = $product->stock ?? 0;

            $totalUnitsSold = $product->saleItems->sum('quantity');
            $totalSales     = $product->saleItems->sum(fn($item) => $item->quantity * $item->unit_price);
            $totalCost      = $product->saleItems->sum(fn($item) => $item->quantity * $latestCost);
            $grossProfit    = $totalSales - $totalCost;

            $totalUnitsSoldAll += $totalUnitsSold;
            $totalSalesAll     += $totalSales;
            $totalCostAll      += $totalCost;
            $totalGrossAll     += $grossProfit;

            $sheet->fromArray([[
                $product->name,
                $product->productType->name ?? 'N/A',
                '₱' . number_format($latestSelling, 2),
                '₱' . number_format($latestCost, 2),
                $stock,
                $totalUnitsSold,
                '₱' . number_format($totalSales, 2),
                '₱' . number_format($totalCost, 2),
                '₱' . number_format($grossProfit, 2),
            ]], null, "A{$row}", true);

            $row++;
        }

        // --- Totals row ---
        $sheet->fromArray([[
            'TOTAL', '', '', '', '',
            $totalUnitsSoldAll,
            '₱' . number_format($totalSalesAll, 2),
            '₱' . number_format($totalCostAll, 2),
            '₱' . number_format($totalGrossAll, 2),
        ]], null, "A{$row}", true);

        $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);

        // --- Sales Table Styling ---
        $sheet->getStyle('A22:O22')->getFont()->setBold(true);

        // ✅ Auto fit all columns
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ✅ Auto height for rows
        $highestRow = $sheet->getHighestRow();
        for ($rowIndex = 1; $rowIndex <= $highestRow; $rowIndex++) {
            $sheet->getRowDimension($rowIndex)->setRowHeight(-1);
        }

        // ✅ Wrap text + vertical center
        $sheet->getStyle("A1:" . $sheet->getHighestColumn() . $sheet->getHighestRow())
            ->getAlignment()
            ->setWrapText(true)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        return [
            1  => ['font' => ['bold' => true]],
            14 => ['font' => ['bold' => true]],
            15 => ['font' => ['bold' => true]],
            22 => ['font' => ['bold' => true]],
        ];
    }

    public function query()
    {
        return $this->query
            ->with([
                'member',
                'customer',
                'user',
                'items.product.purchaseOrderItems.purchaseOrder',
                'items.product.productType',
            ]);
    }

    public function headings(): array
    {
        return [
            'Reference',
            'Customer',
            'Cashier',
            'Date',
            'Subtotal',
            'Cost of Goods',
            'Gross Profit',
            'Gross Profit %',
            'Tax',
            'Discount',
            'Member Markup',
            'Total',
            'Payment Method',
            'Status',
            'Items'
        ];
    }

    public function map($sale): array
    {
        $costOfGoods = $sale->items->sum(function($item) {
            $unit_price = $item->product?->purchaseOrderItems
                ?->filter(fn($poItem) =>
                    $poItem->purchaseOrder?->status !== 'draft' &&
                    ($poItem->purchaseOrder?->po_number === 'MANUAL' ||
                        in_array($poItem->purchaseOrder?->status, ['completed','partially_received']))
                )
                ->sortByDesc('created_at')
                ->first()?->unit_price;

            return $item->quantity * ($unit_price ?? 0);
        });

        $grossProfit = $sale->subtotal - $costOfGoods;
        $grossProfitPercentage = $sale->subtotal > 0 ? ($grossProfit / $sale->subtotal) * 100 : 0;

        $items = $sale->items->map(function($item) {
            $type = $item->product->productType->name ?? 'Unknown';
            return sprintf(
                "%s (%s) (x%d)",
                $item->product->name,
                $type,
                $item->quantity
            );
        })->join("\n");

        $customerDisplay = 'Walk-in Customer';
        if ($sale->member_id && $sale->member) {
            $customerDisplay = $sale->member->name . ' (Member)';
        } elseif ($sale->customer_id && $sale->customer && !$sale->customer->member_id) {
            $customerDisplay = $sale->customer->name;
        } elseif ($sale->customer_id && $sale->customer && $sale->customer->member_id && $sale->customer->member) {
            $customerDisplay = $sale->customer->member->name . ' (Member)';
        }

        return [
            $sale->reference,
            $customerDisplay,
            $sale->user?->name,
            $sale->created_at?->format('M j, Y : g:i A'),
            '₱' . number_format($sale->subtotal, 2),
            '₱' . number_format($costOfGoods, 2),
            '₱' . number_format($grossProfit, 2),
            number_format($grossProfitPercentage, 2) . '%',
            '₱' . number_format($sale->tax, 2),
            '₱' . number_format($sale->discount, 2),
            '₱' . number_format($sale->markup_amount, 2),
            '₱' . number_format($sale->total, 2),
            $sale->payment_method,
            $sale->status,
            $items
        ];
    }
}
