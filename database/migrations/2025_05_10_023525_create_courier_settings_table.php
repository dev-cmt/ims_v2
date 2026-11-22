<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCourierSettingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('courier_settings', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('pathao_is_active')->default(0);
            $table->longText('pathao_access_token')->nullable();
            $table->longText('pathao_refresh_token')->nullable();
            $table->string('pathao_client_id')->nullable();
            $table->text('pathao_client_secret')->nullable();
            $table->string('pathao_username')->nullable();
            $table->string('pathao_password')->nullable();
            $table->string('pathao_store_id')->nullable();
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
        Schema::dropIfExists('courier_settings');
    }
}
