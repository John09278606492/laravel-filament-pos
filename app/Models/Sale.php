<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'customer_id',
        'member_id',
        'user_id',
        'payment_method',
        'payment_amount',
        'subtotal',
        'tax',
        'discount',
        'markup_amount',
        'total',
        'change',
        'status',
        'monthly_charge',
        'last_charge_date',
    ];

    protected $casts = [
        'last_charge_date' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public static function generateReference(): string
    {
        $latestSale = self::latest()->first();
        $lastNumber = $latestSale ? intval(substr($latestSale->reference, 4)) : 0;
        $nextNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);

        return 'INV-'.$nextNumber;
    }

    public function calculateMonthlyCharge(): float
    {
        if ($this->payment_method !== 'Credit' || $this->status !== 'credit') {
            return 0;
        }

        // If last_charge_date is null, treat as 1 month for the first charge
        $monthsSinceLastCharge = $this->last_charge_date ? now()->diffInMonths($this->last_charge_date) : 1;
        if ($monthsSinceLastCharge === 0) {
            return 0;
        }

        // Monthly charge is always equal to markup_amount per month
        $monthlyCharge = $this->markup_amount * $monthsSinceLastCharge;
        return round($monthlyCharge, 2);
    }

    public function applyMonthlyCharge(): void
    {
        if ($this->payment_method !== 'Credit' || $this->status !== 'credit') {
            return;
        }

        $monthlyCharge = $this->calculateMonthlyCharge();
        if ($monthlyCharge > 0) {
            $this->monthly_charge += $monthlyCharge;
            $this->total += $monthlyCharge;
            $this->last_charge_date = now();
            $this->save();
        }
    }

    public function getNextChargeDueDate(): ?\Carbon\Carbon
    {
        // If never charged, use created_at; otherwise, use last_charge_date
        $baseDate = $this->last_charge_date ?? $this->created_at;
        return $baseDate ? $baseDate->copy()->addMonth() : null;
    }

    public function isChargeDue(): bool
    {
        $dueDate = $this->getNextChargeDueDate();
        // Only charge if due date is today or in the past, and not fully paid
        return $dueDate && now()->greaterThanOrEqualTo($dueDate) && $this->total > $this->payment_amount;
    }

    public function autoApplyMonthlyChargeIfDue()
    {
        if ($this->isChargeDue()) {
            $this->applyMonthlyCharge();
        }
    }
}
