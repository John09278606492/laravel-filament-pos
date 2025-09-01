<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->onDelete('restrict');
            $table->string('po_number')->unique();
            $table->string('returned_number')->nullable();
            $table->datetime('date');
            $table->enum('status', ['draft', 'pending', 'partially_received', 'completed','returned'])->default('draft');
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();

            // Signature fields
            $table->string('prepared_by_name')->nullable();
            $table->text('prepared_by_signature')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->text('approved_by_signature')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
