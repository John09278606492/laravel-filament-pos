<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryExcelExport implements WithMultipleSheets
{
    use Exportable;

    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function sheets(): array
    {
        return [
            'Inventory Summary' => new InventorySummarySheet($this->query),
            'Detailed Inventory' => new InventoryDetailedSheet($this->query),
            'Low Stock Alert' => new LowStockSheet($this->query),
            'Out of Stock' => new OutOfStockSheet($this->query),
        ];
    }
}

class InventorySummarySheet implements FromQuery, WithHeadings, WithMapping, WithCustomStartCell, WithStyles, WithTitle
{
    use Exportable;

    protected Builder $query;
    protected array $summary;

    public function __construct(Builder $query)
    {
        $this->query = $query;
        $this->calculateSummary();
    }

    protected function calculateSummary()
    {
        $products = $this->query->with(['category', 'unit', 'productType', 'latest_purchase_order_item'])->get();

        $totalProducts = $products->count();
        $totalStockQuantity = $products->sum('stock');
        $totalInventoryValue = $products->sum(function ($product) {
            return (float) $product->stock * (float) $product->selling_price;
        });
        $totalInventoryCost = $products->sum(function ($product) {
            $costPrice = $product->latest_purchase_order_item?->unit_price ?? 0;
            return (float) $product->stock * (float) $costPrice;
        });
        $lowStockProducts = $products->where('stock', '>', 0)->where('stock', '<=', 10)->count();
        $outOfStockProducts = $products->where('stock', '=', 0)->count();

        $this->summary = [
            'Total Products' => $totalProducts,
            'Total Stock Quantity' => $totalStockQuantity,
            'Total Inventory Value' => '₱' . number_format($totalInventoryValue, 2),
            'Total Inventory Cost' => '₱' . number_format($totalInventoryCost, 2),
            'Total Profit Potential' => '₱' . number_format($totalInventoryValue - $totalInventoryCost, 2),
            'Low Stock Products' => $lowStockProducts,
            'Out of Stock Products' => $outOfStockProducts,
            'Report Generated' => now()->format('F j, Y g:i A'),
        ];
    }

    public function query()
    {
        // Return empty query since we're showing summary data
        return Product::query()->whereRaw('1 = 0');
    }

    public function startCell(): string
    {
        return 'A1';
    }

    public function headings(): array
    {
        return [
            'INVENTORY SUMMARY REPORT',
            '',
            'Metric',
            'Value'
        ];
    }

    public function map($row): array
    {
        // This won't be called since query returns empty
        return [];
    }

    public function styles(Worksheet $sheet)
    {
        // Title
        $sheet->setCellValue('A1', 'INVENTORY SUMMARY REPORT');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Date
        $sheet->setCellValue('A2', 'Generated on: ' . now()->format('F j, Y g:i A'));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');

        // Headers
        $sheet->setCellValue('A4', 'Metric');
        $sheet->setCellValue('B4', 'Value');
        $sheet->getStyle('A4:B4')->getFont()->setBold(true);

        // Summary data
        $row = 5;
        foreach ($this->summary as $metric => $value) {
            $sheet->setCellValue('A' . $row, $metric);
            $sheet->setCellValue('B' . $row, $value);
            $row++;
        }

        // Auto-size columns
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        return [];
    }

    public function title(): string
    {
        return 'Summary';
    }
}

class InventoryDetailedSheet implements FromQuery, WithHeadings, WithMapping, WithCustomStartCell, WithStyles, WithTitle
{
    use Exportable;

    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query->with(['category', 'unit', 'productType', 'latest_purchase_order_item']);
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function headings(): array
    {
        return [
            'Product Name',
            'Barcode',
            'Category',
            'Type',
            'Current Stock',
            'Unit',
            'Selling Price (₱)',
            'Total Value (₱)',
            'Total Cost (₱)',
            'Last Cost Price (₱)',
            'Profit Margin (%)',
            'Can Supply',
            'Last Updated'
        ];
    }

    public function map($product): array
    {
        $costPrice = $product->latest_purchase_order_item?->unit_price ?? 0;
        $sellingPrice = (float) $product->selling_price;
        $profitMargin = 'N/A';
        
        if ($costPrice > 0) {
            $margin = (($sellingPrice - $costPrice) / $costPrice) * 100;
            $profitMargin = number_format($margin, 1) . '%';
        }

        return [
            $product->name,
            $product->barcode,
            $product->category?->name ?? 'N/A',
            $product->productType?->name ?? 'N/A',
            number_format((float) $product->stock, 2),
            $product->unit?->unit_name ?? 'N/A',
            number_format((float) $product->selling_price, 2),
            number_format((float) $product->stock * (float) $product->selling_price, 2),
            $costPrice > 0 ? number_format((float) $product->stock * (float) $costPrice, 2) : 'N/A',
            $costPrice > 0 ? number_format($costPrice, 2) : 'N/A',
            $profitMargin,
            $product->can_supply ? 'Yes' : 'No',
            $product->updated_at->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Title
        $sheet->setCellValue('A1', 'DETAILED INVENTORY REPORT');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Header row styling
        $sheet->getStyle('A3:L3')->getFont()->setBold(true);
        
        // Auto-size all columns
        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return [];
    }

    public function title(): string
    {
        return 'Detailed Inventory';
    }
}

class LowStockSheet implements FromQuery, WithHeadings, WithMapping, WithCustomStartCell, WithStyles, WithTitle
{
    use Exportable;

    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query->with(['category', 'unit', 'productType'])
            ->where('stock', '>', 0)
            ->where('stock', '<=', 10)
            ->orderBy('stock', 'asc');
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function headings(): array
    {
        return [
            'Product Name',
            'Category',
            'Current Stock',
            'Unit',
            'Selling Price (₱)',
            'Total Value (₱)',
            'Total Cost (₱)',
            'Can Supply'
        ];
    }

    public function map($product): array
    {
        return [
            $product->name,
            $product->category?->name ?? 'N/A',
            number_format((float) $product->stock, 2),
            $product->unit?->unit_name ?? 'N/A',
            number_format((float) $product->selling_price, 2),
            number_format((float) $product->stock * (float) $product->selling_price, 2),
            number_format((float) $product->stock * ($product->latest_purchase_order_item?->unit_price ?? 0), 2),
            $product->can_supply ? 'Yes' : 'No',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Title
        $sheet->setCellValue('A1', 'LOW STOCK ALERT (≤ 10 units)');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A1')->getFill()->setFillType('solid')->getStartColor()->setRGB('FFF2CC');

        // Header row styling
        $sheet->getStyle('A3:H3')->getFont()->setBold(true);
        
        // Auto-size all columns
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return [];
    }

    public function title(): string
    {
        return 'Low Stock Alert';
    }
}

class OutOfStockSheet implements FromQuery, WithHeadings, WithMapping, WithCustomStartCell, WithStyles, WithTitle
{
    use Exportable;

    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query->with(['category', 'unit', 'productType'])
            ->where('stock', '=', 0)
            ->orderBy('name', 'asc');
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function headings(): array
    {
        return [
            'Product Name',
            'Category',
            'Unit',
            'Selling Price (₱)',
            'Can Supply',
            'Last Updated'
        ];
    }

    public function map($product): array
    {
        return [
            $product->name,
            $product->category?->name ?? 'N/A',
            $product->unit?->unit_name ?? 'N/A',
            number_format((float) $product->selling_price, 2),
            $product->can_supply ? 'Yes' : 'No',
            $product->updated_at->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Title
        $sheet->setCellValue('A1', 'OUT OF STOCK PRODUCTS');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A1')->getFill()->setFillType('solid')->getStartColor()->setRGB('FFCDD2');

        // Header row styling
        $sheet->getStyle('A3:F3')->getFont()->setBold(true);
        
        // Auto-size all columns
        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return [];
    }

    public function title(): string
    {
        return 'Out of Stock';
    }
}
