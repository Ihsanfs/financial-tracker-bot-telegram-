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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_user_id')->constrained('telegram_users')->onDelete('cascade');
            $table->date('period_start'); // Tanggal mulai
            $table->date('period_end'); // Tanggal akhir
            $table->decimal('total_income', 15, 2)->default(0); // Total pemasukan
            $table->decimal('total_expense', 15, 2)->default(0); // Total pengeluaran
            $table->decimal('net_balance', 15, 2)->default(0); // Saldo bersih
            $table->json('category_breakdown')->nullable(); // Rincian per kategori
            $table->timestamps();

            $table->index('telegram_user_id');
            $table->index('period_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
