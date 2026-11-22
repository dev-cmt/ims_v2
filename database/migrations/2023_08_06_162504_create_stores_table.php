<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStoresTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('type')->comment('1=general single vendor ecommerce, 2=advance single vendor ecommerce');
            $table->string('name');
            $table->string('contact_person');
            $table->string('phone');
            $table->text('address')->nullable();
            $table->string('base_url')->nullable();
            $table->string('ep_products')->nullable();
            $table->string('ep_categories')->nullable();
            $table->string('ep_attributes')->nullable();
            $table->tinyInteger('status')->default('1')->comment('0=inactive, 1=active');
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
        Schema::dropIfExists('stores');
    }
}
