<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchasesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->cascadeOnDelete();
            $table->string('memo_number')->nullable();
            $table->date('date');
            $table->tinyInteger('status')->default(0);
            $table->string('remarks')->nullable();
            $table->decimal('sub_total', 10,4)->default(0);
            $table->decimal('discount', 10,4)->default(0);
            $table->decimal('tax', 10,4)->default(0);
            $table->decimal('previous_due', 10,4)->default(0);
            $table->decimal('total', 10,4)->default(0);
            $table->decimal('paid_amount', 10,4)->default(0);
            $table->decimal('due_amount', 10,4)->default(0);
            $table->string('payment_mode')->nullable();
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
        Schema::dropIfExists('purchases');
    }
}
