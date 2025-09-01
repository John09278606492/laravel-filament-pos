<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'member_id',
        'email',
        'phone',
        'address',
    ];

    public static function generateUniqueName(): string
    {
        do {
            $number = mt_rand(100000, 999999);
            $name = 'Customer '.$number;
            $exists = self::where('name', $name)->exists();
        } while ($exists);

        return $name;
    }

    public static function createDefault(): self
    {
        return self::create([
            'name' => self::generateUniqueName(),
            'member_id' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
        ]);
    }

    public static function createDefaultMember($member_id): self
    {
        return self::create([
            'name' => null,
            'member_id' => $member_id,
            'email' => null,
            'phone' => null,
            'address' => null,
        ]);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

}
