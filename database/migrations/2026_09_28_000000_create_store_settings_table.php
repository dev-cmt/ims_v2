<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->text('fb_pixels')->nullable()->after('seventon_api_token');
            $table->text('google_trackings')->nullable()->after('fb_pixels');
        });
    }

    public function down()
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['fb_pixels', 'google_trackings']);
        });
    }
};
