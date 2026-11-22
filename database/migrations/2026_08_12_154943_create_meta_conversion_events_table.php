<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMetaConversionEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('meta_conversion_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id')->index();
            $table->string('event_name')->default('Purchase');
            $table->string('event_id')->unique(); // ডুপ্লিকেশন রোধ করার জন্য ইউনিক ইভেন্ট আইডি (যেমন: purchase_sale_105)
            $table->string('status')->default('pending'); // sent, failed ইত্যাদি
            $table->longText('payload')->nullable(); // Meta-তে যা পাঠানো হয়েছে
            $table->longText('response')->nullable(); // Meta থেকে যা রেসপন্স এসেছে
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();


            // একই অর্ডারের জন্য একই ইভেন্ট যেন দ্বিতীয়বার এন্ট্রি না হতে পারে
            $table->unique(['sale_id', 'event_name']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('meta_conversion_events');
    }
}
