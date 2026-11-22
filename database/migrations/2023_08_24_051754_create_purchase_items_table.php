<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->foreign('purchase_id')->references('id')->on('purchases')->cascadeOnDelete();
            $table->bigInteger('product_id');
            $table->string('sku')->nullable();
            $table->integer('purchase_qty')->nullable();
            $table->integer('recived_qty')->nullable();
            $table->integer('quantity')->nullable();
            $table->decimal('purchase_cost', 10, 4)->default(0);
            $table->decimal('sell_price', 10, 4)->default(0);
//            $table->decimal('discount', 10,4)->default(0);
//            $table->decimal('tax', 10,4)->default(0);
//            $table->integer('profit_margin')->default(0);
            $table->decimal('total', 10, 4)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('purchase_items');
    }
}
