<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('receipt_details', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('address');
            $table->string('email');
            $table->string('phone_number');
            $table->string('stock_threshold');
//            $table->string('printer_name');
            $table->timestamps();
        });

        // Insert a default row
        DB::table('receipt_details')->insert([
            'company_name' => 'Loon Service Providers Multi-Purpose Cooperative',
            'address' => '2nd floor Mercado De Loon Cogon Norte Loon Bohol, Loon, Philippines',
            'email' => 'loonserviceproviders-mcp@gmail.com',
            'phone_number' => '09298903442',
            'stock_threshold' => '10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_details');
    }
};
