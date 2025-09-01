<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Enums\FontWeight;

class InventoryResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationLabel = 'Inventory';

    protected static ?string $pluralModelLabel = 'Inventory';

    protected static ?string $modelLabel = 'Inventory Item';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationGroup = 'Inventory Management';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['category', 'unit', 'productType', 'latest_purchase_order_item'])
            ->where('is_active', true);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // This resource is primarily for viewing inventory, not editing
                Forms\Components\Placeholder::make('readonly_notice')
                    ->label('')
                    ->content('This is a read-only inventory view. To modify products, use the Products resource.')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Product Name')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::SemiBold),

                TextColumn::make('barcode')
                    ->label('Barcode')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('productType.name')
                    ->label('Type')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('stock')
                    ->label('Current Stock')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->color(fn (string $state): string => match (true) {
                        (float) $state <= 10 => 'danger',
                        (float) $state <= 50 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('unit.unit_name')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('selling_price')
                    ->label('Selling Price')
                    ->money('PHP')
                    ->sortable(),

                TextColumn::make('inventory_value')
                    ->label('Total Value')
                    ->money('PHP')
                    ->sortable()
                    ->getStateUsing(function (Model $record): float {
                        return (float) $record->stock * (float) $record->selling_price;
                    })
                    ->weight(FontWeight::SemiBold),

                TextColumn::make('total_cost')
                    ->label('Total Cost')
                    ->money('PHP')
                    ->sortable()
                    ->getStateUsing(function (Model $record): float {
                        $costPrice = $record->latest_purchase_order_item?->unit_price ?? 0;
                        return (float) $record->stock * (float) $costPrice;
                    })
                    ->weight(FontWeight::SemiBold)
                    ->placeholder('N/A')
                    ->color(fn (string $state): string => 
                        $state === '₱0.00' ? 'gray' : 'info'
                    ),

                TextColumn::make('latest_purchase_order_item.unit_price')
                    ->label('Last Cost Price')
                    ->money('PHP')
                    ->toggleable()
                    ->placeholder('N/A'),

                TextColumn::make('profit_margin')
                    ->label('Profit Margin')
                    ->getStateUsing(function (Model $record): string {
                        $costPrice = $record->latest_purchase_order_item?->unit_price ?? 0;
                        $sellingPrice = (float) $record->selling_price;
                        
                        if ($costPrice <= 0) {
                            return 'N/A';
                        }
                        
                        $margin = (($sellingPrice - $costPrice) / $costPrice) * 100;
                        return number_format($margin, 1) . '%';
                    })
                    ->toggleable()
                    ->color(fn (string $state): string => match (true) {
                        $state === 'N/A' => 'gray',
                        (float) str_replace('%', '', $state) < 10 => 'danger',
                        (float) str_replace('%', '', $state) < 25 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('can_supply')
                    ->label('Can Supply')
                    ->badge()
                    ->getStateUsing(fn (Model $record): string => $record->can_supply ? 'Yes' : 'No')
                    ->color(fn (string $state): string => $state === 'Yes' ? 'success' : 'gray')
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('productType')
                    ->relationship('productType', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('unit')
                    ->relationship('unit', 'unit_name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('stock_level')
                    ->label('Stock Level')
                    ->options([
                        'low' => 'Low Stock (≤ 10)',
                        'medium' => 'Medium Stock (11-50)',
                        'high' => 'High Stock (> 50)',
                        'out_of_stock' => 'Out of Stock (0)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            function (Builder $query, $value): Builder {
                                return match ($value) {
                                    'low' => $query->where('stock', '>', 0)->where('stock', '<=', 10),
                                    'medium' => $query->where('stock', '>', 10)->where('stock', '<=', 50),
                                    'high' => $query->where('stock', '>', 50),
                                    'out_of_stock' => $query->where('stock', '=', 0),
                                    default => $query,
                                };
                            }
                        );
                    }),

                SelectFilter::make('can_supply')
                    ->label('Can Supply')
                    ->options([
                        '1' => 'Yes',
                        '0' => 'No',
                    ]),
            ])
            ->actions([
                // Read-only resource, no actions
            ])
            ->bulkActions([
                // No bulk actions for inventory view
            ])
            ->defaultSort('name', 'asc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInventory::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false; // Inventory is read-only, products are created via ProductResource
    }

    public static function canEdit(Model $record): bool
    {
        return false; // Inventory is read-only, products are edited via ProductResource
    }

    public static function canDelete(Model $record): bool
    {
        return false; // Inventory is read-only, products are deleted via ProductResource
    }

    public static function getNavigationBadge(): ?string
    {
        $lowStockCount = static::getModel()::where('is_active', true)
            ->where('stock', '>', 0)
            ->where('stock', '<=', 10)
            ->count();
        
        return $lowStockCount > 0 ? (string) $lowStockCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $lowStockCount = static::getModel()::where('is_active', true)
            ->where('stock', '>', 0)
            ->where('stock', '<=', 10)
            ->count();
        
        return $lowStockCount > 0 ? "{$lowStockCount} products with low stock" : null;
    }
}
