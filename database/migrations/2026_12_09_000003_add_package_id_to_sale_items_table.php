<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sale_items', 'package_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->unsignedBigInteger('package_id')->nullable()->after('product_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'package_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropColumn('package_id');
            });
        }
    }
};
