<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PurchaseOrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseOrderItems';
    protected static ?string $title = 'Cost Prices';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('purchase_order_id')
                ->label('Purchase Order ID')
//                ->default('MANUAL')
                ->hidden()
                ->dehydrated(true),

            Forms\Components\TextInput::make('unit_price')
                ->required()
                ->numeric()
                ->maxValue(9999999999),

            Forms\Components\TextInput::make('quantity')
                ->default(0)
                ->hidden()
                ->dehydrated(true), // ✅ ensure it's submitted too
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('Cost Price')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date Added')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Manually Add Cost Price')
                    ->using(function (array $data) {
                        // Ensure dummy supplier exists
                        $supplier = \App\Models\Supplier::firstOrCreate(
                            ['name' => 'Dummy Supplier'],
                            [
                                'email' => 'dummy@supplier.test',
                                'phone' => '0000000000',
                                'address' => 'System-generated fallback supplier',
                            ]
                        );

                        // Create or get dummy purchase order
                        $dummyPo = PurchaseOrder::firstOrCreate(
                            ['po_number' => 'MANUAL'],
                            [
                                'supplier_id' => $supplier->id,
                                'date' => now(),
                                'status' => 'completed',
                                'total_amount' => 0,
                                'notes' => 'Manual entry',
                                'prepared_by_name' => 'System',
                            ]
                        );

                        // Attach dummy PO ID and force quantity to 0
                        $data['purchase_order_id'] = $dummyPo->id;
                        $data['quantity'] = 0;
                        $data['subtotal'] = 0;

                        // Use current product's ID
                        $data['product_id'] = $this->ownerRecord->id;

                        return PurchaseOrderItem::create($data);
                    }),
            ])
            ->defaultSort('created_at', 'DESC')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}
