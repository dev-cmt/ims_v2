<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('category_ids')->nullable();
            $table->bigInteger('store_ids')->nullable();
            $table->bigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('sku')->unique();
            $table->longText('description')->nullable();
            $table->string('image')->nullable();
            $table->string('hover_image')->nullable();
            $table->json('image_gallery')->nullable();
            $table->json('choice_attributes')->nullable();
            $table->date('expire_date')->nullable();
            $table->integer('tax')->nullable()->comment('as %');
            $table->decimal('product_cost', 10,4)->default(0);
            $table->decimal('regular_price', 10,4)->default(0);
            $table->decimal('sale_price', 10,4)->default(0);
            $table->integer('alert_quantity')->default(5);
            $table->integer('sold_quantity')->default(0);
            $table->integer('total_stock')->default(0);
            $table->tinyInteger('has_variant')->default(0);
            $table->text('choice_attributes')->nullable();
            $table->text('delivery_text')->nullable();
            $table->integer('position')->default(0);
            $table->boolean('free_shipping')->default(false)->comment('0=No, 1=Yes');
            $table->string('product_tag', 100)->nullable()->comment('e.g., New Arrival, Best Selling');
            $table->tinyInteger('status')->default(0)->comment('0=inactive, 1=active');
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
        Schema::dropIfExists('products');
    }
}
