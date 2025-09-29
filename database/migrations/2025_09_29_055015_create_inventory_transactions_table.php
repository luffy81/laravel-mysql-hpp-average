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
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('description'); // Bisa juga 'type' (Pembelian/Penjualan)
            $table->date('transaction_date');
            $table->integer('qty');
            $table->decimal('price', 15, 4)->nullable(); // Harga input, hanya untuk pembelian
            $table->decimal('cost', 15, 4);
            $table->decimal('total_cost', 15, 4);
            $table->integer('qty_balance');
            $table->decimal('value_balance', 15, 4);
            $table->decimal('hpp', 15, 4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
    }
};
