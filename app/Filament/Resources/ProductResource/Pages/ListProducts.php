<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\ReceiptDetails;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Products')
                ->badge(static::getModel()::count()),

            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(static::getModel()::where('is_active', true)->count()),

            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(static::getModel()::where('is_active', false)->count()),

            'low_stock' => Tab::make('Low Stock')
                ->modifyQueryUsing(function (Builder $query) {
                    $threshold = ReceiptDetails::getDetails()->stock_threshold ?? 10;

                    $query->where('stock', '<=', $threshold);
                })
                ->badge(function () {
                    $threshold = ReceiptDetails::first()?->stock_threshold ?? 10;

                    return static::getModel()::where('stock', '<=', $threshold)->count();
                })
                ->badgeColor('danger'),
        ];
    }
}
