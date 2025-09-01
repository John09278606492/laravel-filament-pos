<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseOrderResource\Pages;
use App\Models\Category;
use App\Models\PurchaseOrder;
use App\Models\Product;
use App\Models\ReceiptDetails;
use App\Models\Supplier;
use App\Models\Unit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Filament\Support\Facades\FilamentView;
use Filament\Actions\Action;
use Filament\Support\Enums\ActionSize;
use Illuminate\Support\Facades\Blade;
use App\Filament\RelationManagers\PurchaseOrderItemsRelationManager;
use Illuminate\Support\Str;
use Saade\FilamentAutograph\Forms\Components\SignaturePad;
use Ysfkaya\FilamentPhoneInput\Forms\PhoneInput;


class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationGroup = 'Purchase Order Management';
    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Grid::make()
                            ->schema([
                                Forms\Components\Select::make('supplier_id')
                                    ->relationship('supplier', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(2)
                                    ->createOptionModalHeading('Add Supplier')
                                    ->createOptionForm([
                                        Forms\Components\Section::make()
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required()
                                                    ->maxLength(255)
                                                    ->extraInputAttributes([
                                                        'onInput' => 'this.value = this.value.replace(/\\b\\w/g, char => char.toUpperCase())',
                                                    ]),
                                                Forms\Components\TextInput::make('email')
                                                    ->email()
                                                    ->required()
                                                    ->maxLength(255),
                                                PhoneInput::make('phone')
                                                    ->strictMode()
                                                    ->required()
                                                    ->defaultCountry('philippines'),
                                                Forms\Components\Textarea::make('address')
                                                    ->required()
                                                    ->maxLength(65535)
                                                    ->rows(3),
                                            ])
                                    ])
                                    ->createOptionUsing(function (array $data) {
                                        $supplier = Supplier::create([
                                            'name' => $data['name'],
                                            'email' => $data['email'],
                                            'phone' => $data['phone'],
                                            'address' => $data['address'],
                                        ]);

                                        return $supplier->id;
                                    }),
                                Forms\Components\DatePicker::make('date')
                                    ->required()
                                    ->default(now()),
                                Forms\Components\TextInput::make('po_number')
                                    ->default(fn() => PurchaseOrder::generatePoNumber())
                                    ->disabled()
                                    ->dehydrated()
                                    ->required(),
                            ])
                            ->columns(4),
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Product')
                                    ->preload()
                                    ->relationship('product', 'name')
                                    ->getOptionLabelFromRecordUsing(fn(Model $record) => $record->productType
                                        ? "{$record->name} ({$record->productType->name}, {$record->unit->unit_name})"
                                        : "{$record->name}")
                                    ->required()
                                    ->extraInputAttributes([
                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                    ])
                                    ->searchable()
                                    ->reactive()
                                    ->createOptionForm([
                                        Forms\Components\Section::make()
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required()
                                                    ->extraInputAttributes([
                                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                                    ])
                                                    ->maxLength(255),
                                                Forms\Components\TextInput::make('barcode')
                                                    ->label('Barcode')
                                                    ->required()
                                                    ->unique(),
                                                Forms\Components\Select::make('category_id')
                                                    ->label('Category')
                                                    ->preload()
                                                    ->extraInputAttributes([
                                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                                    ])
                                                    ->relationship('category', 'name')
                                                    ->searchable()
                                                    ->required()
                                                    ->createOptionModalHeading('Add Category')
                                                    ->createOptionForm([
                                                        Forms\Components\TextInput::make('name')
                                                            ->required()
                                                            ->live(onBlur: true)
                                                            ->extraInputAttributes([
                                                                'onInput' => 'this.value = this.value.toUpperCase()',
                                                            ])
                                                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                                                $set('slug', \Illuminate\Support\Str::slug($state));
                                                            }),
                                                        Forms\Components\TextInput::make('slug')
                                                            ->disabled()
                                                            ->dehydrated()
                                                            ->required()
                                                            ->unique(Category::class, 'slug', ignoreRecord: true),
                                                        Forms\Components\Textarea::make('description')
                                                            ->columnSpanFull(),
                                                        Forms\Components\Toggle::make('is_active')
                                                            ->label('Active')
                                                            ->default(true),
                                                    ])
                                                    ->createOptionUsing(function (array $data) {
                                                        $category = Category::create([
                                                            'name' => $data['name'],
                                                            'slug' => $data['slug'],
                                                            'description' => $data['description'],
                                                            'is_active' => $data['is_active'],
                                                        ]);

                                                        return $category->id;
                                                    }),
                                                Forms\Components\Select::make('unit_id')
                                                    ->preload()
                                                    ->relationship('unit', 'unit_name')
                                                    ->label('Unit')
                                                    ->searchable()
                                                    ->required()
                                                    ->createOptionModalHeading('Add Unit')
                                                    ->createOptionForm([
                                                        Forms\Components\Section::make()
                                                            ->schema([
                                                                Forms\Components\TextInput::make('unit_name')
                                                                    ->required()
                                                                    ->extraInputAttributes([
                                                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                                                    ])
                                                            ]),
                                                    ])
                                                    ->createOptionUsing(function (array $data) {
                                                        $unit = Unit::create([
                                                            'unit_name' => $data['unit_name'],
                                                        ]);

                                                        return $unit->id;
                                                    }),
                                                Forms\Components\TextInput::make('selling_price')
                                                    ->required()
                                                    ->numeric()
                                                    ->prefix('₱'),
                                                Forms\Components\TextInput::make('stock')
                                                    ->required()
                                                    ->readOnly(true)
                                                    ->numeric()
                                                    ->default(0),
                                                Forms\Components\Toggle::make('is_active')
                                                    ->required()
                                                    ->default(true),
                                                Forms\Components\Textarea::make('description')
                                                    ->maxLength(65535)
                                                    ->columnSpanFull(),
                                                Forms\Components\Select::make('product_type_id')
                                                    ->relationship('productType', 'name')
                                                    ->label('Product Type')
                                                    ->preload()
                                            ])
                                    ])
                                    ->createOptionModalHeading('Add Product')
                                    ->createOptionUsing(function (array $data) {
                                        $supplier = Product::create([
                                            'name' => $data['name'],
                                            'barcode' => $data['barcode'],
                                            'category_id' => $data['category_id'],
                                            'unit_id' => $data['unit_id'],
                                            'selling_price' => $data['selling_price'],
                                            'stock' => $data['stock'],
                                            'is_active' => $data['is_active'],
                                            'description' => $data['description'],
                                            'product_type_id' => $data['product_type_id'],
                                        ]);

                                        return $supplier->id;
                                    })
                                    ->afterStateUpdated(function ($state, $get, $set) {
                                        if (!$state) {
                                            $set('unit_price', null);
                                            $set('subtotal', null);
                                            return;
                                        }

                                        if ($product = Product::query()->find($state)) {
                                            $set('unit_price', $product->price);
                                            $quantity = $get('quantity') ?? 1;
                                            $set('subtotal', $product->price * $quantity);
                                        } else {
                                            $set('unit_price', null);
                                            $set('subtotal', null);
                                        }
                                    }),
                                Forms\Components\TextInput::make('quantity')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1)
                                    ->rules(['required', 'numeric', 'min:1'])
                                    ->validationMessages([
                                        'min' => 'Quantity must be at least 1.',
                                        'numeric' => 'Quantity must be a valid number.',
                                    ])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, $get, $set) {
                                        $quantity = $state ?? 0;
                                        $unitPrice = $get('unit_price') ?? 0;
                                        
                                        // Only calculate if both values are valid
                                        if ($quantity > 0 && $unitPrice >= 0) {
                                            $set('subtotal', $quantity * $unitPrice);
                                        }
                                    }),
                                Forms\Components\TextInput::make('unit_price')
                                    ->numeric()
                                    ->required()
                                    ->prefix('₱')
                                    ->minValue(0.01)
                                    ->rules(['required', 'numeric', 'min:0.01'])
                                    ->validationMessages([
                                        'min' => 'Unit price must be at least ₱0.01.',
                                        'numeric' => 'Unit price must be a valid number.',
                                    ])
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, $get, $set) {
                                        $unitPrice = $state ?? 0;
                                        $quantity = $get('quantity') ?? 0;
                                        
                                        // Only calculate if both values are valid
                                        if ($quantity > 0 && $unitPrice >= 0) {
                                            $set('subtotal', $quantity * $unitPrice);
                                        }
                                    }),
                                Forms\Components\TextInput::make('subtotal')
                                    ->disabled()
                                    ->dehydrated()
                                    ->numeric()
                                    ->prefix('₱'),
                            ])
                            ->columns(4)
                            ->defaultItems(1),
                        Forms\Components\Textarea::make('notes')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                        Forms\Components\Grid::make()
                            ->schema([
                                Forms\Components\TextInput::make('prepared_by_name')
                                    ->maxLength(1000),
                                SignaturePad::make('prepared_by_signature')
                                    ->label(__('Sign here'))
                                    ->dotSize(2.0)
                                    ->lineMinWidth(0.5)
                                    ->lineMaxWidth(2.5)
                                    ->penColor('#000')
                                    ->penColorOnDark('#000'),
                                Forms\Components\TextInput::make('approved_by_name')
                                    ->maxLength(1000),
                                SignaturePad::make('approved_by_signature')
                                    ->label(__('Sign here'))
                                    ->dotSize(2.0)
                                    ->penColor('#000')
                                    ->penColorOnDark('#000')
                                    ->lineMinWidth(0.5)
                                    ->lineMaxWidth(2.5),
                            ])
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('po_number', '!=', 'MANUAL'))
            ->columns([
                Tables\Columns\TextColumn::make('po_number')
                    ->label('PO Number')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('PO number copied'),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('date')
                    ->date('M d, Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'draft' => 'warning',
                        'pending' => 'primary',
                        'partially_received' => 'info',
                        'completed' => 'success',
                        'returned' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->money('PHP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('supplier')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('Return')
                    ->visible(function (PurchaseOrder $record): bool {
                        return in_array($record->status, ['completed', 'partially_received']) &&
                            $record->purchaseOrderItems->contains(function ($item) {
                                return optional($item->product)->stock > 0;
                            });
                    })
                    // ->hidden(fn($record) => $record->purchaseOrderItem->product->stock > 0)
                    ->icon('heroicon-o-arrow-left')
                    ->action(
                        function (PurchaseOrder $record, array $data) {
                            $returnOrder = self::getModel()::create([
                                'supplier_id' => $record->supplier_id,
                                'date' => now(),
                                'po_number' => 'RTN-' . str_pad(strval(random_int(0, 99999999)), 8, '0', STR_PAD_LEFT),
                                'returned_number' => $record->po_number,
                                'status' => 'returned',
                            ]);

                            foreach ($data['items'] as $item) {
                                $returnOrder->items()->create([
                                    'product_id' => $item['product_id'],
                                    'quantity' => $item['quantity'],
                                    'unit_price' => $item['unit_price'],
                                    'subtotal' => $item['subtotal'],
                                ]);
                                $minusStock = Product::find($item['product_id']);
                                if ($minusStock) {
                                    $minusStock->decrement('stock', $item['quantity']);
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title('Purchase Order Returned')
                                ->body('The purchase order has been returned successfully.')
                                ->send();
                        }
                    )
                    ->label('Return')
                    ->form([
                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('supplier_id')
                                            ->columnSpan(2)
                                            ->readOnly()
                                            ->default(fn(PurchaseOrder $record) => $record->supplier?->name),
                                        Forms\Components\DatePicker::make('date')
                                            ->required()
                                            ->default(fn(PurchaseOrder $record) => $record->created_at),
                                        Forms\Components\TextInput::make('po_number')
                                            ->default(fn(PurchaseOrder $record) => $record->po_number)
                                            ->disabled()
                                            ->dehydrated()
                                            ->required(),
                                    ])
                                    ->columns(4),
                                Forms\Components\Repeater::make('items')
                                    ->label('Return Items')
                                    ->schema([
                                        Forms\Components\Select::make('product_id')
                                            ->label('Product')
                                            ->options(\App\Models\Product::pluck('name', 'id'))
                                            ->disabled()
                                            ->dehydrated()
                                            ->required(),
                                        Forms\Components\TextInput::make('quantity')
                                            ->numeric()
                                            ->maxValue(fn(PurchaseOrder $record) => $record->items->sum('quantity'))
                                            ->minValue(1)
                                            ->required()
                                            ->rules(['required', 'numeric', 'min:1'])
                                            ->validationMessages([
                                                'min' => 'Quantity must be at least 1.',
                                                'numeric' => 'Quantity must be a valid number.',
                                            ])
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($state, $get, $set) {
                                                $quantity = $state ?? 0;
                                                $unitPrice = $get('unit_price') ?? 0;
                                                
                                                // Only calculate if both values are valid
                                                if ($quantity > 0 && $unitPrice >= 0) {
                                                    $set('subtotal', $quantity * $unitPrice);
                                                }
                                            }),
                                        Forms\Components\TextInput::make('unit_price')
                                            ->numeric()
                                            ->readOnly()
                                            ->prefix('₱')
                                            ->required(),
                                        Forms\Components\TextInput::make('subtotal')
                                            ->disabled()
                                            ->dehydrated()
                                            ->numeric()
                                            ->prefix('₱'),
                                    ])
                                    ->columns(4)
                                    ->default(fn(PurchaseOrder $record) => $record->items->map(function ($item) {
                                        return [
                                            'product_id' => $item->product_id,
                                            'quantity' => $item->product->stock, // Or $item->quantity if you want full return
                                            'unit_price' => $item->unit_price,
                                            'subtotal' => $item->unit_price,
                                        ];
                                    })->toArray()),
                            ])
                    ]),

                Tables\Actions\EditAction::make()
                    ->visible(fn(PurchaseOrder $record): bool => $record->canBeEdited()),
                Tables\Actions\Action::make('submit')
                    ->visible(fn(PurchaseOrder $record): bool => $record->status === 'draft')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->action(function (PurchaseOrder $record) {
                        $record->submit();
                        Notification::make()
                            ->success()
                            ->title('Purchase Order Submitted')
                            ->body('The purchase order has been submitted successfully.')
                            ->send();
                    }),
                Tables\Actions\Action::make('receive')
                    ->visible(fn(PurchaseOrder $record): bool => $record->canReceiveItems())
                    ->icon('heroicon-o-truck')
                    ->url(fn(PurchaseOrder $record): string => static::getUrl('receive', ['record' => $record])),
                Tables\Actions\Action::make('print')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->label('Print PO')
                    ->url(fn(PurchaseOrder $record, ReceiptDetails $details): string => route('purchase-orders.print', [
                        'purchaseOrder' => $record->id,
                        'details' => $details
                    ]))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->visible(fn(PurchaseOrder $record): bool => $record->status === 'draft'),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseOrders::route('/'),
            'create' => Pages\CreatePurchaseOrder::route('/create'),
            'view' => Pages\ViewPurchaseOrder::route('/{record}'),
            'edit' => Pages\EditPurchaseOrder::route('/{record}/edit'),
            'receive' => Pages\ReceivePurchaseOrder::route('/{record}/receive'),
        ];
    }
}
