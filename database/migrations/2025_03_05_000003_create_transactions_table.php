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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained('telegram_users')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
            $table->enum('type', ['income', 'expense']); // Tipe transaksi
            $table->decimal('amount', 15, 2); // Jumlah uang
            $table->string('description')->nullable(); // Deskripsi transaksi
            $table->date('transaction_date'); // Tanggal transaksi
            $table->timestamps();

            // Index untuk query lebih cepat
            $table->index('telegram_user_id');
            $table->index('transaction_date');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
