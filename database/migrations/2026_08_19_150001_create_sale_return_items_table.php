<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSaleReturnItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('sale_return_items')) {
            Schema::create('sale_return_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sale_return_id');
                $table->string('sku')->nullable();
                $table->integer('quantity')->default(1);
                $table->decimal('unit_price', 12, 4)->default(0);
                $table->boolean('is_restockable')->default(true)->comment('1=Restockable, 0=Damaged / Not in stock');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sale_return_items');
    }
}
