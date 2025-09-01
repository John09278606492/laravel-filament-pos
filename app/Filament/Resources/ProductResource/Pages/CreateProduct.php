<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ProductStockHistory;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use App\Models\SubUnit;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

//    protected function afterCreate(): void
//    {
//        $data = $this->form->getState();
//
//        if (($data['can_supply'] ?? false) && !empty($data['subunit'])) {
//            SubUnit::create([
//                'name' => $data['subunit'],
//                'unit_id' => $data['unit_id'],
//                'conversion_rate' => $data['subunit_conversion_rate'] ?? 1,
//                'product_id' => $this->record->id,
//            ]);
//        }
//    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Remove subunit fields before creating product
        unset($data['subunit'], $data['subunit_conversion_rate']);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $original = $this->record->fresh();

        $sellingPriceChanged = $data['selling_price'] != $original->selling_price;

        if ($sellingPriceChanged) {
            ProductPriceHistory::create([
                'product_id' => $original->id,
                'old_price' => $original->selling_price,
                'new_price' => $data['selling_price'],
                'user_id' => auth()->id(),
            ]);
        }

        return $data;
    }
}
