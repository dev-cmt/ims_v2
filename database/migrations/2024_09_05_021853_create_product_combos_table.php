<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductCombosTable extends Migration
{
    public function up()
    {
        Schema::create('product_combos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('combo_product_id'); // combo product
            $table->unsignedBigInteger('product_id'); // main product
            $table->decimal('sale_price', 10, 2)->default(0);
            $table->decimal('discount_price', 10, 2)->default(0);
            $table->timestamps();

            // Foreign key constraint
            $table->foreign('combo_product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_combos');
    }
}
