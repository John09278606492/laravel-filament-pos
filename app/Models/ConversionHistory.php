<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversionHistory extends Model
{
    protected $fillable = [
        'source_product_id',
        'target_product_id',
        'source_quantity',
        'target_quantity',
        'source_unit_id',
        'target_unit_id',
        'conversion_rate',
        'converted_by_id',
    ];

    protected $casts = [
        'source_quantity' => 'decimal:2',
        'target_quantity' => 'decimal:2',
        'conversion_rate' => 'decimal:2',
    ];

    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }

    public function targetProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }

    public function sourceUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'source_unit_id');
    }

    public function targetUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'target_unit_id');
    }

    public function convertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by_id');
    }
}