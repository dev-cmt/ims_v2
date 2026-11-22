<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseItemBatchesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_item_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_item_id');
            $table->unsignedBigInteger('product_id');
            $table->string('item_code', 100)->nullable();
            $table->string('sticker_code', 30)->unique();   // format: yymmdd-XXXX
            $table->string('invoice_id', 100)->nullable();  // sale invoice_id
            $table->boolean('is_sold')->default(false);
            $table->unsignedInteger('scan_count')->default(0);
            $table->timestamps();

            $table->foreign('purchase_item_id')
                  ->references('id')
                  ->on('purchase_items')
                  ->onDelete('cascade');

            $table->index('product_id');
            $table->index('invoice_id');
            $table->index('is_sold');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('purchase_item_batches');
    }
}
