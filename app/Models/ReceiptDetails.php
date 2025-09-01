<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceiptDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'address',
        'phone_number',
        'email',
        'stock_threshold',
    ];

    /**
     * Get all receipt details.
     */
    public static function getDetails(): ReceiptDetails
    {
        return static::firstOrCreate([], [
            'company_name' => 'Loon Service Providers Multi-Purpose Cooperative',
            'address' => '2nd floor Mercado De Loon Cogon Norte Loon Bohol, Loon, Philippines',
            'email' => 'loonserviceproviders-mcp@gmail.com',
            'phone_number' => '0929 890 3442',
            'stock_threshold' => '10',
        ]);
    }

    /**
     * Update all receipt details.
     */
    public static function setDetails(array $data): void
    {
        $details = static::firstOrCreate([]);
        $details->update($data);
    }
}
