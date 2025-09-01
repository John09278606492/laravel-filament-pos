<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversion_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_product_id')->constrained('products');
            $table->foreignId('target_product_id')->constrained('products');
            $table->decimal('source_quantity', 10, 2);
            $table->decimal('target_quantity', 10, 2);
            $table->foreignId('source_unit_id')->constrained('units');
            $table->foreignId('target_unit_id')->constrained('units');
            $table->decimal('conversion_rate', 10, 2);
            $table->foreignId('converted_by_id')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversion_histories');
    }
};