<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hotel-wise FAQs (question / answer, both rich text) managed from the hotel workspace.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_hotel_faq')) {
            return;
        }

        Schema::create('tbl_hotel_faq', function (Blueprint $table) {
            $table->increments('fld_id');
            $table->unsignedInteger('fld_hotel_id')->index();
            $table->text('fld_question');
            $table->longText('fld_answer')->nullable();
            $table->unsignedInteger('fld_order')->default(0);
            $table->tinyInteger('fld_status')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_hotel_faq');
    }
};
