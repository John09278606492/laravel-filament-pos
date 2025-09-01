<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'supplier_id',
        'po_number',
        'returned_number',
        'date',
        'status',
        'total_amount',
        'notes',
        'prepared_by_name',
        'prepared_by_signature',
        'approved_by_name',
        'approved_by_signature',
    ];

    protected $casts = [
        'date' => 'datetime',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        // Set initial status
        static::creating(function ($purchaseOrder) {
            $purchaseOrder->status = $purchaseOrder->status ? 'returned' : 'draft';
        });

    }

    public function recalculateTotal(): void
    {
        $this->total_amount = $this->items()->sum('subtotal');
        $this->save();
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function canBeEdited(): bool
    {
        return $this->status === 'draft';
    }

    public function canReceiveItems(): bool
    {
        return in_array($this->status, ['pending', 'partially_received']);
    }

    public function submit(): void
    {
        if ($this->status !== 'draft') {
            throw new \InvalidArgumentException('Only draft orders can be submitted');
        }

        if ($this->items->isEmpty()) {
            throw new \InvalidArgumentException('Cannot submit empty purchase order');
        }

        $this->status = 'pending';
        $this->save();
    }

    public static function generatePoNumber(): string
    {
        // Generate 6-digit random number
        $poNumber = 'PO-' . str_pad(strval(random_int(0, 999999)), 6, '0', STR_PAD_LEFT);

        // Check if it exists
        if (self::where('po_number', $poNumber)->exists()) {
            // Try once more with a 7-digit fallback
            $poNumber = 'PO-' . str_pad(strval(random_int(0, 9999999)), 7, '0', STR_PAD_LEFT);
        }

        return $poNumber;
    }


    public function returns()
    {

    }
}
