<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_packages')) {
            Schema::create('product_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->string('package_name');
                $table->string('discount_text')->nullable();
                $table->decimal('pkg_regular_price', 12, 2)->nullable();
                $table->decimal('pkg_sale_price', 12, 2)->default(0);
                $table->integer('pkg_stock_out')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_packages');
    }
};
