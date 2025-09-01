<?php

namespace App\Filament\Resources\InventoryResource\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class InventoryStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $query = Product::query()->where('is_active', true);

        // Total Products
        $totalProducts = $query->count();

        // Total Stock Quantity
        $totalStockQuantity = $query->sum('stock');

        // Total Inventory Value (stock * selling_price)
        $totalInventoryValue = $query->get()->sum(function ($product) {
            return (float) $product->stock * (float) $product->selling_price;
        });

        // Total Inventory Cost (stock * cost_price)
        $totalInventoryCost = $query->get()->sum(function ($product) {
            $costPrice = $product->latest_purchase_order_item?->unit_price ?? 0;
            return (float) $product->stock * (float) $costPrice;
        });

        // Low Stock Products (stock > 0 and <= 10)
        $lowStockProducts = $query->where('stock', '>', 0)->where('stock', '<=', 10)->count();

        // Out of Stock Products (stock = 0)
        $outOfStockProducts = $query->where('stock', '=', 0)->count();

        // Products with High Value (> 10,000 PHP total value)
        $highValueProducts = $query->get()->filter(function ($product) {
            return ((float) $product->stock * (float) $product->selling_price) > 10000;
        })->count();

        // Total Profit Potential
        $totalProfitPotential = $totalInventoryValue - $totalInventoryCost;

        return [
            Stat::make('Total Products', number_format($totalProducts))
                ->description('Active products in inventory')
                ->icon('heroicon-o-cube')
                ->color('primary'),

            Stat::make('Total Stock Quantity', number_format($totalStockQuantity, 2))
                ->description('Total units across all products')
                ->icon('heroicon-o-squares-plus')
                ->color('info'),

            Stat::make('Total Inventory Value', '₱' . number_format($totalInventoryValue, 2))
                ->description('Total value of current stock')
                ->icon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Total Inventory Cost', '₱' . number_format($totalInventoryCost, 2))
                ->description('Total cost of current stock')
                ->icon('heroicon-o-currency-dollar')
                ->color('info'),

            Stat::make('Low Stock Alert', number_format($lowStockProducts))
                ->description('Products with stock ≤ 10 units')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($lowStockProducts > 0 ? 'warning' : 'success'),

            Stat::make('Out of Stock', number_format($outOfStockProducts))
                ->description('Products with zero stock')
                ->icon('heroicon-o-x-circle')
                ->color($outOfStockProducts > 0 ? 'danger' : 'success'),

            Stat::make('High Value Items', number_format($highValueProducts))
                ->description('Products with value > ₱10,000')
                ->icon('heroicon-o-star')
                ->color('primary'),

            Stat::make('Total Profit Potential', '₱' . number_format($totalProfitPotential, 2))
                ->description('Total potential profit from current inventory')
                ->icon('heroicon-o-arrow-trending-up')
                ->color($totalProfitPotential > 0 ? 'success' : 'danger'),
        ];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
