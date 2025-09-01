<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MonthlySalesDetailsSheet implements FromQuery, WithHeadings, WithMapping, WithStyles
{
    protected $month;
    protected $year;

    public function __construct($month, $year)
    {
        $this->month = $month;
        $this->year = $year;
    }

    public function query()
    {
        return Sale::query()
            ->with([
                'member',
                'customer.member',
                'user',
                'items.product.productType',
                'items.product.unit',
                'items.product.purchaseOrderItems.purchaseOrder'
            ])
            ->whereMonth('created_at', $this->month)
            ->whereYear('created_at', $this->year);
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
        // Calculate cost of goods using accurate method
        $costOfGoods = 0;
        foreach ($sale->items as $item) {
            $product = $item->product;
            if (!$product) continue;

            $saleDate = $sale->created_at;
            $purchaseItem = $product->purchaseOrderItems()
                ->whereHas('purchaseOrder', function ($q) {
                    $q->whereNotIn('status', ['draft', 'cancelled']);
                })
                ->whereDate('created_at', '<=', $saleDate)
                ->orderByDesc('created_at')
                ->first();

            $costPrice = $purchaseItem?->unit_price ?? 0;
            $costOfGoods += $item->quantity * $costPrice;
        }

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
            $sale->user->name ?? 'Unknown',
            $sale->created_at->format('Y-m-d H:i:s'),
            '₱' . number_format($sale->subtotal, 2),
            '₱' . number_format($costOfGoods, 2),
            '₱' . number_format($grossProfit, 2),
            number_format($grossProfitPercentage, 2) . '%',
            '₱' . number_format($sale->tax, 2),
            '₱' . number_format($sale->discount, 2),
            '₱' . number_format($sale->member_markup ?? 0, 2),
            '₱' . number_format($sale->total, 2),
            $sale->payment_method,
            $sale->status,
            $items
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set header row style
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);
        $sheet->getStyle('A1:O1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-fit all columns with minimum width
        foreach(range('A','O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $sheet->getColumnDimension($col)->setWidth(12); // Minimum width
        }

        // Set specific widths for certain columns
        $sheet->getColumnDimension('A')->setWidth(15); // Reference
        $sheet->getColumnDimension('B')->setWidth(20); // Customer
        $sheet->getColumnDimension('O')->setWidth(30); // Items

        // Add borders to all data
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle("A1:O{$highestRow}")
            ->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Center align numeric columns
        $sheet->getStyle("E1:M{$highestRow}")->getAlignment()->setHorizontal('center');

        // Wrap text for Items column
        $sheet->getStyle("O1:O{$highestRow}")->getAlignment()->setWrapText(true);

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
