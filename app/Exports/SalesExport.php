<?php

namespace App\Exports;

use App\Models\Sale;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesExport implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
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
            'Items',
            'Product Types',
        ];
    }

    public function map($sale): array
    {
        // Calculate cost of goods
        $costOfGoods = $sale->items->sum(function($item) {
            return $item->quantity * ($item->product->latest_purchase_order_item?->unit_price ?? 0);
        });

        // Calculate gross profit
        $grossProfit = $sale->subtotal - $costOfGoods;
        
        // Calculate gross profit percentage
        $grossProfitPercentage = $sale->subtotal > 0 ? ($grossProfit / $sale->subtotal) * 100 : 0;

        // Format items list
        $items = $sale->items->map(function($item) {
            return sprintf(
                "%s (x%d) - Unit Cost: ₱%s, Price: ₱%s",
                $item->product->name,
                $item->quantity,
                number_format($item->product->latest_purchase_order_item?->unit_price ?? 0, 2),
                number_format($item->price, 2)
            );
        })->join("\n");

        // Format product types list
        $productTypes = $sale->items->map(function($item) {
            return $item->product->name . ' (' . ($item->product->productType->name ?? 'Unknown') . ')';
        })->join(", ");

        return [
            $sale->reference,
            $sale->customer_display,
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
            $items,
            $productTypes,
        ];
    }
} 