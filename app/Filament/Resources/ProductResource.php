<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Http\Controllers\BarcodeController;
use App\Models\Category;
use App\Models\ConversionHistory;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductTypeName;
use App\Models\PurchaseOrderItem;
use App\Models\Unit;
use DefStudio\SearchableInput\Forms\Components\SearchableInput;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->with(['subunits', 'latest_purchase_order_item']);
    }

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 4;
    protected static ?string $navigationGroup = 'Inventory Management';

    private static function generateUniqueBarcode(): string
    {
        do {
            $number = '';
            for ($i = 0; $i < 12; $i++) {
                $number .= mt_rand(0, 9);
            }

            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += $number[$i] * ($i % 2 ? 3 : 1);
            }
            $checkDigit = (10 - ($sum % 10)) % 10;
            $barcode = $number . $checkDigit;

            $exists = Product::where('barcode', $barcode)->exists();
        } while ($exists);

        return $barcode;
    }

    public static function form(Form $form): Form
    {

        return $form
            ->schema([
                SearchableInput::make('name')
                    ->label('Product Name')
                    ->required()
                    ->helperText('Enter a product name (Note: Please enter the same product name if you want a RETAIL of a WHOLESALE)')
                    ->extraInputAttributes([
                        'onInput' => 'this.value = this.value.toUpperCase()',
                    ])
                    ->searchUsing(function (string $search) {
                        return Product::query()
                            ->when($search, function ($query, $search) {
                                $query->where('name', 'like', "%$search%");
                            })
                            ->pluck('name')
                            ->values()
                            ->sortBy('name')
                            ->toArray();
                    }),
                Forms\Components\TextInput::make('barcode')
                    ->label('Barcode')
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('category_id')
                    ->label('Category')
                    ->preload()
                    ->relationship('category', 'name')
                    ->searchable()
                    ->required()
                    ->editOptionModalHeading('Edit Category')
                    ->createOptionModalHeading('Add Category')
                    ->editOptionForm([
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
                            ->unique(),
                        Forms\Components\Textarea::make('description')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
                Forms\Components\Select::make('unit_id')
                    ->relationship('unit', 'unit_name')
                    ->label('Base Unit')
                    ->searchable()
                    ->extraInputAttributes([
                        'onInput' => 'this.value = this.value.toUpperCase()',
                    ])
                    ->preload()
                    ->required()
                    ->editOptionModalHeading('Edit Unit')
                    ->createOptionModalHeading('Add Unit')
                    ->editOptionForm([
                        Forms\Components\Section::make()
                            ->schema([
                                Forms\Components\TextInput::make('unit_name')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->extraInputAttributes([
                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                    ]),
                            ]),
                    ])
                    ->createOptionForm([
                        Forms\Components\Section::make()
                            ->schema([
                                Forms\Components\TextInput::make('unit_name')
                                    ->required()
                                    ->unique()
                                    ->extraInputAttributes([
                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                    ]),
                            ]),
                    ]),
                Forms\Components\TextInput::make('selling_price')
                    ->label('Base Selling Price')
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
                Forms\Components\Toggle::make('can_supply')
                    ->label('Can Supply')
                    ->required()
                    ->reactive()
                    ->default(fn ($record) => $record?->can_supply ?? false)
                    ->dehydrated()
                    ->afterStateUpdated(function (callable $get, callable $set, $state) {
                        if (!$state) {
                            // Filter only the existing (saved) subunits
                            $existingSubunits = collect($get('subunits'))
                                ->filter(fn ($subunit) => isset($subunit['id'])) // Keep only subunits with an ID
                                ->values()
                                ->toArray();

                            $set('subunits', $existingSubunits);
                        }

                        if ($state === true) {
                            // Set WHOLESALE product type automatically
                            $wholesaleTypeId = \App\Models\ProductType::where('name', 'WHOLESALE')->value('id');
                            $set('product_type_id', $wholesaleTypeId);
                        }

                        if ($state === false) {
                            $set('product_type_id', null);
                        }
                    })
//                    ->visible(fn ($record) => strtoupper($record->productType?->name ?? '') !== 'RETAIL')
                    ->disabled(function ($record) {
                        return strtoupper($record->productType?->name ?? '') === 'WHOLESALE'
                            && $record->subunit !== null;
                    })
                    ->afterStateHydrated(function ($component, $state, $record) {
                        if (
                            strtoupper($record->productType?->name ?? '') === 'WHOLESALE'
                            && !empty($record->subunit)
                            && $record->conversion_rate && $record->conversion_rate != 1
                        ) {
                            $component->state(true);
                        }
                    }),
                Forms\Components\Section::make('')
                    ->visible(function (callable $get, $record) {
                        return $get('can_supply') === true && filled($record?->id);
                    })
                    ->schema([
                        Forms\Components\Repeater::make('subunits')
                            ->label('Sub Unit')
                            ->relationship('subunits') // must match Product::subunits()
                            ->schema([
                                SearchableInput::make('name')
                                    ->label('Sub Unit Name')
                                    ->helperText('Enter a subunit name (required when Can Supply is enabled)')
                                    ->required()
//                                    ->required(fn (callable $get, $record) =>
//                                        $get('can_supply') === true && filled($record?->id)
//                                    )
                                    ->extraInputAttributes([
                                        'onInput' => 'this.value = this.value.toUpperCase()',
                                    ])
                                    ->searchUsing(function (string $search) {
                                        return Unit::query()
                                            ->where('unit_name', 'like', "%$search%")
                                            ->pluck('unit_name')
                                            ->sort()
                                            ->values()
                                            ->toArray();
                                    }),

                                Forms\Components\Hidden::make('product_id')
                                    ->label('Product ID')
                                    ->default(fn ($get, $record) => $record?->id ?? null)
                                    ->required(fn ($get, $record) => filled($record?->id)),

                                Forms\Components\Hidden::make('unit_id')
                                    ->label('Unit ID')
                                    ->default(fn ($get) => $get('../../unit_id')) // Traverse to parent form's `unit_id`
                                    ->required(fn ($get) => filled($get('../../unit_id'))),

                                Forms\Components\TextInput::make('conversion_rate')
                                    ->label('Conversion Rate')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required()
//                                    ->required(fn ($get, $record) =>
//                                        $get('can_supply') === true && filled($record?->id)
//                                    ),
                            ])
//                            ->required(fn ($get, $record) =>
//                                $get('can_supply') === true && filled($record?->id)
//                            )
//                            ->visible(fn ($get, $record) =>
//                                $get('can_supply') === true && filled($record?->id)
//                            )
                            ->columns(2)
                            ->columnSpanFull()
                    ])
                    ->columns(2),
                // ->columnSpan(2),
                Forms\Components\Textarea::make('description')
                    ->maxLength(65535)
                    ->columnSpanFull(),
                Forms\Components\Select::make('product_type_id')
                    ->relationship('productType', 'name')
                    ->label('Product Type')
                    ->preload()
                    ->searchable()
                    ->required(fn (callable $get) => $get('can_supply') === true) // 👈 required only if can_supply is ON
                    ->disabled(fn (callable $get) => $get('can_supply') === true)
                    ->dehydrated()
                    ->reactive()
                    ->afterStateUpdated(function (callable $get, callable $set, $state) {
                        if (!$state) {
                            // Filter only the existing (saved) subunits
                            $existingSubunits = collect($get('subunits'))
                                ->filter(fn ($subunit) => isset($subunit['id'])) // Keep only subunits with an ID
                                ->values()
                                ->toArray();

                            $set('subunits', $existingSubunits);
                        }

                        // Retrieve the selected product type name
                        $productTypeName = \App\Models\ProductType::find($state)?->name;

                        if ($productTypeName === 'RETAIL') {
                            $set('can_supply', false);
                        }

                        if ($productTypeName === 'WHOLESALE') {
                            $set('can_supply', true);
                        }
                    })
                    ->afterStateHydrated(function ($state, callable $get, callable $set) {
                        $wholesaleTypeId = \App\Models\ProductType::where('name', 'WHOLESALE')->value('id');

                        // Automatically turn on can_supply if WHOLESALE is selected
                        if ($state === $wholesaleTypeId) {
                            $set('can_supply', true);
                        }

                        if (!$state === $wholesaleTypeId) {
                            $set('can_supply', false);
                        }

                        if ($get('can_supply') === true) {
                            $wholesaleTypeId = \App\Models\ProductType::where('name', 'WHOLESALE')->value('id');
                            $set('product_type_id', $wholesaleTypeId);
                        }
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('barcode')
                    ->searchable()
                    ->copyable()
                    ->size('sm')
                    ->weight('bold')
                    ->color('gray')
                    ->copyMessage('Barcode copied'),
                Tables\Columns\TextColumn::make('category.name')
                    ->size('sm')
                    ->weight('bold')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Product Name / Type')
                    ->size('xl')
                    ->weight('bold')
                    ->description(fn (?Product $record) => $record?->productType ? "{$record->productType->name}" : null)
                    ->searchable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stock')
                    ->formatStateUsing(function (?Product $record) {
//                        if ($record?->unit) {
//                            return "number_format($record?->stock, 2) {$record->unit->unit_name}s";
//                        }
                        return number_format($record?->stock, 2);
                    })
                    ->description(fn (?Product $record) => $record?->unit ? "Stock in {$record->unit->unit_name}s" : null)
                    ->size('xl')
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('selling_price')
                    ->label('Base Selling Price')
                    ->money('PHP')
                    ->size('xl')
                    ->weight('bold')
                    ->description(fn($record) => 'Per ' . $record->unit?->unit_name)
                    ->sortable(),
                Tables\Columns\TextColumn::make('latest_purchase_order_item.unit_price')
                    ->label('Cost Price')
                    ->money('PHP')
                    ->size('sm')
                    ->color('gray')
                    ->weight('bold')
                    ->description('Latest')
                    ->placeholder('N/A')
                    ->sortable(),
                Tables\Columns\IconColumn::make('has_subunit')
                    ->label('Has Subunit')
                    ->boolean()
                    ->state(fn ($record) => $record->subunits()->exists()),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->size('sm')
                    ->weight('bold')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->size('sm')
                    ->weight('bold')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active status')
                    ->placeholder('All products')
                    ->trueLabel('Active products')
                    ->falseLabel('Inactive products'),
            ])
            ->actions([
                Tables\Actions\Action::make('convert_to_retail')
                    ->label('Convert to Retail')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn($record) => $record->can_supply === true && $record->subunits()->exists())
                    ->form([
                        Forms\Components\Select::make('retail_product_id')
                            ->label('Convert To Retail Product')
                            ->options(function (Product $record): Collection {
                                return Product::with(['productType', 'unit'])
                                    ->where('name', 'LIKE', "%{$record->name}%")
                                    ->whereHas('productType', fn($query) =>
                                    $query->where('name', 'RETAIL')
                                    )
                                    ->whereHas('unit', fn($query) =>
                                    $query->whereIn('unit_name', $record->subunits->pluck('name'))
                                    )
                                    ->get()
                                    ->mapWithKeys(function ($product) {
                                        $type = strtoupper($product->productType?->name ?? 'N/A');
                                        $unit = strtoupper($product->unit?->unit_name ?? 'N/A');
                                        $label = "{$product->name} ({$type}, {$unit})";
                                        return [$product->id => $label];
                                    });
                            })
                            ->required()
                            ->searchable(),
                        Forms\Components\TextInput::make('units_to_convert')
                            ->label(fn(Product $record) => "Number of {$record->unit?->unit_name}s to Convert")
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\Placeholder::make('subunit_conversion_info')
                            ->label('Subunit Conversion Rates')
                            ->content(function (Product $record) {
                                if ($record->subunits->isEmpty()) {
                                    return new HtmlString('No subunits available for conversion.');
                                }

                                $content = $record->subunits->map(function ($subunit) use ($record) {
                                    return "• 1 {$record->unit?->unit_name} = {$subunit->conversion_rate} {$subunit->name}";
                                })->join('<br>');

                                return new HtmlString($content);
                            })
                            ->extraAttributes([
                                'class' => 'text-gray-600 font-bold pl-4',
                            ]),
                    ])
                    ->action(function (Product $record, array $data) {
                        try {
                            $retailProduct = Product::find($data['retail_product_id']);
                            $unitsToConvert = $data['units_to_convert'];

                            // Find the matching subunit conversion rate by matching subunit name to retail product's unit name
                            $conversionRate = $record->subunits->firstWhere('name', $retailProduct->unit->unit_name)?->conversion_rate;

                            if (!$conversionRate) {
                                throw new \Exception("No matching subunit conversion found for '{$record->unit->unit_name}' with unit '{$retailProduct->unit->unit_name}'.");
                            }

                            if ($record->stock < $unitsToConvert) {
                                $productName = $record->name;
                                $productType = strtoupper($record->productType?->name ?? 'N/A');
                                $unitName = $record->unit?->unit_name ?? 'units';

                                throw new \Exception("Insufficient stock for {$productName} - {$productType}. Available: {$record->stock} {$unitName}s");
                            }

                            // Calculate how many retail units we get by multiplying
                            $retailUnits = $unitsToConvert * $conversionRate;

                            \DB::beginTransaction();

                            // Decrease wholesale stock
                            $record->decrement('stock', $unitsToConvert);

                            // Increase retail stock
                            $retailProduct->increment('stock', $retailUnits);

                            // Record conversion history
                            ConversionHistory::create([
                                'source_product_id' => $record->id,
                                'target_product_id' => $retailProduct->id,
                                'source_quantity' => $unitsToConvert,
                                'target_quantity' => $retailUnits,
                                'source_unit_id' => $record->unit_id,
                                'target_unit_id' => $retailProduct->unit_id,
                                'conversion_rate' => $conversionRate,
                                'converted_by_id' => auth()->id(),
                            ]);

                            \DB::commit();

                            $productName = $record->name;
                            $productType = strtoupper($record->productType?->name ?? 'N/A');
                            $retailProductName = $retailProduct->name;
                            $retailProductType = strtoupper($retailProduct->productType?->name ?? 'N/A');

                            Notification::make()
                                ->success()
                                ->title('Stock Converted Successfully')
                                ->body("Converted {$unitsToConvert} {$record->unit->unit_name}s from {$productName} - {$productType} to {$retailUnits} {$retailProduct->unit->unit_name}s in {$retailProductName} - {$retailProductType}")
                                ->send();

                        } catch (\Exception $e) {
                            \DB::rollBack();
                            Notification::make()
                                ->danger()
                                ->title('Error Converting Stock')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('view')
                    ->label('Other Details')
                    ->icon('heroicon-o-eye')
//                    ->visible(fn(Product $record) => $record->productType !== null)
                    ->modalHeading(fn($record) => "{$record->name}")
                    ->modalSubheading('Product Details')
                    ->modalWidth('4xl')
                    ->modalCancelAction(false)
                    ->modalSubmitAction(false)
                    ->form([
                        Forms\Components\Section::make('Product Type Information')
                            ->description('The information about the product type in current date.')
                            ->schema([
                                Forms\Components\Placeholder::make('product_type_name')
                                    ->label('Product Name /  Type')
                                    ->extraAttributes([
                                        'class' => 'text-gray-600 font-bold pl-4'
                                    ])
                                    ->content(fn(Product $record) => $record->name . ' - ' . $record->productType?->name),
                                Forms\Components\Placeholder::make('unit_name')
                                    ->label('Unit Name')
                                    ->extraAttributes([
                                        'class' => 'text-gray-600 font-bold pl-4',
                                    ])
                                    ->content(fn(Product $record) => strtoupper($record->unit?->unit_name ?? 'N/A')),
                                Forms\Components\Placeholder::make('stock')
                                    ->label('Stock')
                                    ->extraAttributes([
                                        'class' => 'text-gray-600 font-bold pl-4'
                                    ])
                                    ->content(fn(Product $record) => number_format($record->stock, 2)),
                                Forms\Components\Placeholder::make('price_per_unit')
                                    ->label('Price Per Unit')
                                    ->extraAttributes([
                                        'class' => 'text-gray-600 font-bold pl-4'
                                    ])
                                    ->content(fn(Product $record) => '₱' . number_format($record->selling_price, 2)),
                            ])
                            ->columns(4),
                        Forms\Components\Placeholder::make('subunit_conversion_info')
                            ->label('Subunit Conversion Rates')
                            ->content(function (Product $record) {
                                if ($record->subunits->isEmpty()) {
                                    return new HtmlString('No subunits available for conversion.');
                                }

                                $content = $record->subunits->map(function ($subunit) use ($record) {
                                    return "• 1 {$record->unit?->unit_name} = {$subunit->conversion_rate} {$subunit->name}";
                                })->join('<br>');

                                return new HtmlString($content);
                            })
                            ->extraAttributes([
                                'class' => 'text-gray-600 font-bold pl-4',
                            ]),
                        Forms\Components\Placeholder::make('conversion_history')
                            ->label('Conversion History')
                            ->visible(fn (Product $record) =>
                                $record->productType && strtoupper($record->productType->name) === 'WHOLESALE'
                            )
                            ->content(function (Product $record) {
                                if (!$record->productType || strtoupper($record->productType->name) !== 'WHOLESALE') {
                                    return new HtmlString('');
                                }

                                $conversions = $record->sourceConversions()
                                    ->with(['targetProduct.productType', 'sourceUnit', 'targetUnit', 'convertedBy'])
                                    ->latest()
                                    ->get();

                                if ($conversions->isEmpty()) {
                                    return new HtmlString('No conversion history available.');
                                }

                                $content = $conversions->map(function ($conversion) {
                                    $productType = $conversion->targetProduct->productType;
                                    $productTypeName = $productType ? " " . $productType->name : "";

                                    $sourceUnit = $conversion->sourceUnit->unit_name;
                                    $sourceQty = $sourceUnit === 'Sack'
                                        ? number_format($conversion->source_quantity, 0)
                                        : number_format($conversion->source_quantity, 2);

                                    $targetUnit = $conversion->targetUnit->unit_name;
                                    $targetQty = $targetUnit === 'Sack'
                                        ? number_format($conversion->target_quantity, 0)
                                        : number_format($conversion->target_quantity, 2);

                                    return "• {$conversion->created_at->format('M d, Y h:i A')} - {$sourceQty} {$sourceUnit} → {$targetQty} {$targetUnit} ({$conversion->targetProduct->name}{$productTypeName}) by {$conversion->convertedBy->name}";
                                })->join('<br>');

                                return new HtmlString($content);
                            })
                            ->extraAttributes([
                                'class' => 'text-gray-600 font-bold pl-4'
                            ]),

                        Forms\Components\Placeholder::make('product_price_history')
                            ->label('Product Price History')
                            ->content(function (Product $record) {
                                $priceHistories = $record->productPriceHistories()
                                    ->latest()
                                    ->get();

                                if ($priceHistories->isEmpty()) {
                                    return new HtmlString('No price history available.');
                                }

                                $content = $priceHistories->map(function ($history) {
                                    $oldPrice = number_format($history->old_price, 2);
                                    $newPrice = number_format($history->new_price, 2);
                                    $changedBy = $history->user?->name ?? 'Unknown';
                                    $changedAt = $history->created_at->format('M d, Y h:i A');

                                    return "• {$changedAt} - ₱{$oldPrice} → ₱{$newPrice} by {$changedBy}";
                                })->join('<br>');

                                return new HtmlString($content);
                            })
                            ->extraAttributes([
                                'class' => 'text-gray-600 font-bold pl-4'
                            ]),
                    ]),
                Tables\Actions\Action::make('print_barcode')
                    ->label('Print Barcode')
                    ->icon('heroicon-o-printer')
                    ->action(function (Product $product) {
                        try {
                            app(BarcodeController::class)->print($product);
                        } catch (\Exception $e) {
                            return back()->with('error', 'Printing failed: ' . $e->getMessage());
                        }

                        Notification::make()
                            ->title('Barcode printed')
                            ->body('Barcode printed successfully.')
                            ->success()
                            ->send();

                        return back()->with('success', 'Barcode printed successfully.');
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(function ($record) {
                        return !(
                            $record->purchaseOrderItems()->exists() ||
                            $record->saleItems()->exists() ||
                            $record->sourceConversions()->exists() ||
                            $record->targetConversions()->exists() ||
                            $record->productPriceHistories()->exists()
                        );
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('print_barcodes')
                    ->label('Print Barcodes')
                    ->icon('heroicon-o-printer')
                    ->action(function ($records) {
                        try {
                            app(BarcodeController::class)->printMultiple($records->pluck('id')->toArray());
                        } catch (\Exception $e) {
                            return back()->with('error', 'Printing failed: ' . $e->getMessage());
                        }

                        Notification::make()
                            ->title('Barcode printed')
                            ->body('Barcode printed successfully.')
                            ->success()
                            ->send();

                        return back()->with('success', 'Barcodes printed successfully.');
                    }),
                //                    ->action(function ($records) {
//                        return redirect()->route('products.barcodes.print', [
//                            'products' => $records->pluck('id')->toArray(),
//                        ]);
//                    }),
//                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ProductResource\RelationManagers\PurchaseOrderItemsRelationManager::class,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
