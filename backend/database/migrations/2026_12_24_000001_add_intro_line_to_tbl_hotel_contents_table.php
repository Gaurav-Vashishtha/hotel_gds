<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short intro line shown on the hotel microsite just before the about content
 * (e.g. "Hotel X is a preferred stay in Goa, ..."). Managed from admin: Hotel -> Home Content.
 * Nullable so existing rows are untouched; an empty value falls back to the default line on the website.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_hotel_contents') || Schema::hasColumn('tbl_hotel_contents', 'fld_intro_line')) {
            return;
        }

        Schema::table('tbl_hotel_contents', function (Blueprint $table) {
            $table->string('fld_intro_line', 500)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_hotel_contents') && Schema::hasColumn('tbl_hotel_contents', 'fld_intro_line')) {
            Schema::table('tbl_hotel_contents', function (Blueprint $table) {
                $table->dropColumn('fld_intro_line');
            });
        }
    }
};
