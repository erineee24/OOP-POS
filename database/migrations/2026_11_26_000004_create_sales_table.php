<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();   // the cashier / operator
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('subtotal', 10, 2);
            $table->string('discount_type', 10)->nullable();
            $table->decimal('discount_value', 10, 2)->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->boolean('vat_enabled')->default(true);
            $table->decimal('tax', 10, 2);
            $table->decimal('total', 10, 2);
            $table->timestamp('completed_at')->nullable()->index();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('sku', 20);          // snapshot: stays correct even if the product changes later
            $table->string('name', 100);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('qty');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20);       // cash | gcash | card
            $table->decimal('amount_due', 10, 2);
            $table->decimal('amount_tendered', 10, 2);
            $table->decimal('change_due', 10, 2)->default(0);
            $table->string('reference', 40)->nullable();
            $table->string('status', 20)->default('paid');   // paid | refunded
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
