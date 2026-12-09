<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'has_package')) {
            Schema::table('products', function (Blueprint $table) {
                $table->tinyInteger('has_package')->default(0)->after('has_variant');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'has_package')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('has_package');
            });
        }
    }
};
