<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'unit_id',
        'conversion_rate',
        'description',
        'product_id'
    ];

    protected $casts = [
        'conversion_rate' => 'decimal:2',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class , 'product_id');
    }
}
