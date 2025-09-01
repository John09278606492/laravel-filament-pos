<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

use App\Models\ConversionHistory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'barcode',
        'description',
        'category_id',
//        'cost_price',
        'unit_id',
        'selling_price',
        'stock',
        'product_type_id',
        'is_active',
        'can_supply',
    ];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'stock' => 'decimal:2',
        'is_active' => 'boolean',
        'can_supply' => 'boolean',
    ];

//    protected static function boot()
//    {
//        parent::boot();
//
//        static::creating(function ($product) {
//            if (empty($product->barcode)) {
//                $product->barcode = static::generateUniqueBarcode();
//            }
//        });
//    }

    public function productPriceHistories(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class);
    }


    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function updateStock($adjustment)
    {
        if ($adjustment >= 0) {
            $this->increment('stock', $adjustment);
        } else {
            // For negative adjustments, use decrement with absolute value
            $this->decrement('stock', abs($adjustment));
        }
    }

//    public static function generateUniqueBarcode()
//    {
//        do {
//            $barcode = Str::random(10);
//        } while (static::where('barcode', $barcode)->exists());
//
//        return $barcode;
//    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function subunits(): HasMany
    {
        return $this->hasMany(SubUnit::class);
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class, 'product_type_id');
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'product_id');
    }

    public function latest_purchase_order_item(): HasOne
    {
        return $this->hasOne(PurchaseOrderItem::class)
            ->leftJoin('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->where(function ($query) {
                $query->where('purchase_orders.status', 'completed')
                      ->orWhere('purchase_orders.po_number', 'MANUAL')
                      ->orWhereNull('purchase_orders.id');
            })
            ->orderByDesc('purchase_order_items.created_at')
            ->select('purchase_order_items.*');
    }

    public function sourceConversions(): HasMany
    {
        return $this->hasMany(ConversionHistory::class, 'source_product_id');
    }

    public function targetConversions(): HasMany
    {
        return $this->hasMany(ConversionHistory::class, 'target_product_id');
    }

    public static function getRetailProducts()
    {
        return static::whereHas('productType', function ($query) {
            $query->where('name', 'Retail');
        })->get();
    }
}
