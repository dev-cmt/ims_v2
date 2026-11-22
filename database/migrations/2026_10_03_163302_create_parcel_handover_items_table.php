<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateParcelHandoverItemsTable extends Migration
{
    public function up()
    {
        Schema::create('parcel_handover_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parcel_handover_id')->index();
            $table->unsignedBigInteger('purchase_id')->nullable()->index();
            $table->string('sku', 100)->nullable();
            $table->string('item_code', 100)->nullable();
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('parcel_handover_id')
                  ->references('id')->on('parcel_handovers')
                  ->cascadeOnDelete();
        });
    }

    public function down()
    {
        Schema::dropIfExists('parcel_handover_items');
    }
}
