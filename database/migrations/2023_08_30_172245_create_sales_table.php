<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('p_id')->nullable();
            $table->unsignedBigInteger('store_id');
            $table->foreign('store_id')->references('id')->on('stores')->cascadeOnDelete();
            //$table->unsignedBigInteger('customer_id');
            $table->string('invoice_no');
            $table->text('shipping_info');
            $table->date('date');
            $table->tinyInteger('tax')->default(0)->comment('%');
            $table->decimal('discount',10,4)->default(0);
            $table->decimal('sub_total',10,4)->default(0);
            $table->decimal('shipping_cost',10,4)->default(0);
            $table->decimal('total',10,4)->default(0);
            $table->decimal('paid',10,4)->default(0);
            $table->decimal('due',10,4)->default(0);
            //$table->string('note')->nullable();
            $table->string('status')->nullable();
            $table->text('error_msg')->nullable();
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
        Schema::dropIfExists('sales');
    }
}
