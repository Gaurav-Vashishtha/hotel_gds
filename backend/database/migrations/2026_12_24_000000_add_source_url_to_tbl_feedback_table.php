<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exact page URL (including query string) a website enquiry / contact form was submitted from.
 * Nullable so existing feedback rows are left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_feedback') || Schema::hasColumn('tbl_feedback', 'fld_source_url')) {
            return;
        }

        Schema::table('tbl_feedback', function (Blueprint $table) {
            $table->string('fld_source_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_feedback') && Schema::hasColumn('tbl_feedback', 'fld_source_url')) {
            Schema::table('tbl_feedback', function (Blueprint $table) {
                $table->dropColumn('fld_source_url');
            });
        }
    }
};
