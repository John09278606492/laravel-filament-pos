<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class  SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'product_name',
        'quantity',
        'unit_price',
        'subtotal',
        'gross_profit'
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

//    public function getGrossProfitAttribute(): float
//    {
//        if (!$this->product) {
//            return 0;
//        }
//
//        $sellingPrice = $this->product->selling_price;
//
//        // Option 1: Use the latest purchase price
//        $latestPOItem = $this->product->purchaseOrderItems()->latest()->first();
//
//        // Option 2 (recommended): Use average unit cost
//        $averageUnitCost = $this->product->purchaseOrderItems()->avg('unit_price') ?? 0;
//
//        $unitCost = $averageUnitCost;
//
//        $quantity = $this->quantity;
//
//        return ($sellingPrice - $unitCost) * $quantity;
//    }

}
