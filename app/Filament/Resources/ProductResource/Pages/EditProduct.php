<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\ProductPriceHistory;
use App\Models\SubUnit;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record) {
            $subunit = SubUnit::where('product_id', $this->record->id)->first();
            if ($subunit) {
                $data['subunit'] = $subunit->name;
                $data['subunit_conversion_rate'] = $subunit->conversion_rate;
            }
        }
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('adjust_stock')
                ->form([
                    Forms\Components\TextInput::make('adjustment')
                        ->numeric()
                        ->required()
                        ->label('Stock Adjustment')
                        ->hint('Use positive number to add stock, negative to reduce')
                        ->helperText('Examples: +10 to add 10 units, -5 to reduce 5 units'),
                    Forms\Components\Textarea::make('notes')
                        ->label('Adjustment Notes')
                        ->rows(2)
                        ->placeholder('Optional: Add notes about this stock adjustment'),
                ])
                ->action(function (array $data): void {
                    $oldStock = $this->record->stock;
                    $adjustment = (float) $data['adjustment'];
                    
                    // Validate that we won't go below 0 stock
                    if ($adjustment < 0 && abs($adjustment) > $oldStock) {
                        Notification::make()
                            ->danger()
                            ->title('Invalid Adjustment')
                            ->body("Cannot reduce stock below 0. Current stock: {$oldStock}, Attempted reduction: " . abs($adjustment))
                            ->send();
                        return;
                    }
                    
                    // Update the stock
                    $this->record->updateStock($adjustment);
                    
                    // Refresh the record to get updated stock
                    $this->record->refresh();
                    $newStock = $this->record->stock;
                    
                    // Create stock history record if notes are provided
                    if (!empty($data['notes'])) {
                        \App\Models\ProductStockHistory::create([
                            'product_id' => $this->record->id,
                            'old_stock' => $oldStock,
                            'new_stock' => $newStock,
                            'adjustment' => $adjustment,
                            'notes' => $data['notes'],
                            'user_id' => auth()->id(),
                        ]);
                    }
                    
                    $adjustmentType = $adjustment >= 0 ? 'added' : 'reduced';
                    $adjustmentAmount = abs($adjustment);
                    
                    Notification::make()
                        ->title('Stock adjusted successfully')
                        ->body("Stock {$adjustmentType}: {$adjustmentAmount} units. New total: {$newStock}")
                        ->success()
                        ->send();
                    
                    // Redirect to the products index page
                    $this->redirect($this->getResource()::getUrl('index'));
                })
                ->requiresConfirmation()
                ->modalHeading('Adjust Product Stock')
                ->modalDescription('This will modify the current stock level. Use positive numbers to add stock or negative numbers to reduce stock.')
                ->modalSubmitActionLabel('Adjust Stock'),
        ];
    }



    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

//    protected function afterSave(): void
//    {
//        $data = $this->form->getState();
//
//        // If the key does not exist, we assume can_supply is true
//        $canSupply = $data['can_supply'] ?? true;
//
//        if (!$canSupply) {
//            // Only delete subunit if user explicitly turned off supply capability
//            $this->record->subunits()->delete();
//            return;
//        }
//
//        if (is_array($data['subunits']) && count($data['subunits']) > 0) {
//            $this->record->subunits()->updateOrCreate(
//                ['product_id' => $this->record->id],
//                [
//                    'name' => $data['subunit'],
//                    'unit_id' => $data['unit_id'],
//                    'conversion_rate' => $data['subunit_conversion_rate'] ?? 1,
//                ]
//            );
//        }
//    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Remove subunit fields before saving product
        unset($data['subunit'], $data['subunit_conversion_rate']);

        // Save price history if selling price changed
        $original = $this->record->fresh();

        if ($original && $data['selling_price'] != $original->selling_price) {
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
