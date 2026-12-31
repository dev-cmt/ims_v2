<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wholesale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('transaction_id')->nullable();
            $table->date('payment_date');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale_payments');
    }
};
