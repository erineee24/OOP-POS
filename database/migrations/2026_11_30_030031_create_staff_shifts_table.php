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
    Schema::create('staff_shifts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->string('register_no')->default('REGISTER #01');
        $table->decimal('opening_cash', 12, 2)->default(0);
        $table->decimal('closing_cash', 12, 2)->nullable();
        $table->timestamp('clocked_in_at');
        $table->timestamp('clocked_out_at')->nullable();
        $table->string('notes')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_shifts');
    }
};
