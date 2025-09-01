<?php

namespace App\Filament\Resources\InventoryResource\Pages;

use App\Filament\Resources\InventoryResource;
use App\Exports\InventoryExcelExport;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\ActionSize;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;

class ListInventory extends ListRecords
{
    protected static string $resource = InventoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label('Export to Excel')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->size(ActionSize::Large)
                ->action(function () {
                    $filename = 'inventory-report-' . now()->format('Y-m-d-H-i-s') . '.xlsx';
                    
                    return Excel::download(
                        new InventoryExcelExport($this->getFilteredTableQuery()),
                        $filename
                    );
                }),

            Action::make('exportPdf')
                ->label('Export to PDF')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->size(ActionSize::Large)
                ->action(function () {
                    $params = [
                        'filters' => $this->tableFilters,
                        'search' => $this->tableSearch,
                    ];
                    return redirect()->to(route('inventory.pdf', $params));
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            InventoryResource\Widgets\InventoryStatsWidget::class,
        ];
    }

    public function getTitle(): string
    {
        return 'Inventory Overview';
    }

    public function getHeading(): string
    {
        return 'Product Inventory';
    }

    public function getSubheading(): string
    {
        $totalProducts = $this->getFilteredTableQuery()->count();
        $lowStockProducts = $this->getFilteredTableQuery()->where('stock', '>', 0)->where('stock', '<=', 10)->count();
        $outOfStockProducts = $this->getFilteredTableQuery()->where('stock', '=', 0)->count();
        
        return "Total: {$totalProducts} products | Low Stock: {$lowStockProducts} | Out of Stock: {$outOfStockProducts}";
    }
}
