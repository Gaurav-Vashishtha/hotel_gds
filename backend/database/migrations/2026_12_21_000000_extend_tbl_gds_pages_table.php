<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns tbl_gds_pages into the CMS for the portal footer pages and the GDS service pages
 * ("Manage Footer" in the admin panel).
 *
 * - adds SEO (meta title / description / keywords), optional image, heading, subtitle,
 *   menu label, SEO URL, section (footer | gds), menu visibility, sort order and publish flag;
 * - tags the existing rows with their section / SEO URL / order;
 * - copies the table to tbl_gds_pages_backup first, then loads the curated GDS service
 *   content the Next.js site was showing (database/data/gds_pages_static.json) into the
 *   matching rows, so the live site looks the same but is now editable.
 */
return new class extends Migration
{
    private const BACKUP = 'tbl_gds_pages_backup';

    /**
     * Existing rows: id => [section, seo url, menu label, sort, show in menu, published, static key].
     * The SEO URL of a GDS page is the Next.js route slugged (Str::slug), e.g. /Seamless-Intregration => seamless-intregration.
     */
    private const ROWS = [
        2 => ['footer', 'about-us', 'About Us', 1, '1', '1', null],
        1 => ['footer', 'contact-us', 'Contact Us', 2, '1', '1', null],
        4 => ['footer', 'services', 'Services', 3, '1', '1', null],
        5 => ['footer', 'refund-policy', 'Refund Policy', 4, '1', '1', null],
        6 => ['footer', 'agreement', 'Agreement', 5, '1', '1', null],
        3 => ['footer', 'privacy-policy', 'Privacy Policy', 6, '1', '1', null],

        8 => ['gds', 'gds', 'GDS Overview', 1, '1', '1', 'gds'],
        10 => ['gds', 'gds-representation-services', 'GDS Representation', 2, '1', '1', 'gds_representation_services'],
        9 => ['gds', 'major-global-distibution-system', 'Global Distribution', 3, '1', '1', 'major_global_distibution_system'],
        24 => ['gds', 'pegasus-distribution', 'Pegasus Distribution', 5, '1', '1', 'Pegasus_Distribution'],
        11 => ['gds', 'hotel-property-management-services', 'Property Management', 6, '1', '1', 'hotel_property_management_services'],
        12 => ['gds', 'website-booking-engine', 'Website Booking Engine', 7, '1', '1', 'website_booking_engine'],
        13 => ['gds', 'ta-commission-process', 'TA Commission Process', 8, '1', '1', 'ta_commission_process'],
        14 => ['gds', 'consortia-rfp-program', 'Consortia & RFP', 9, '1', '1', 'consortia_rfp_program'],
        15 => ['gds', 'channel-management-system', 'Channel Management', 10, '1', '1', 'channel_management_system'],
        17 => ['gds', 'revenue-management-system', 'Revenue Management', 11, '1', '1', 'revenue_management_system'],
        19 => ['gds', 'seamless-intregration', 'Seamless Integration', 12, '1', '1', 'Seamless-Intregration'],
        16 => ['gds', 'gds-contact', 'Contact Us', 99, '1', '1', 'gds_contact'],
        // sub-pages of "Global Distribution" (linked from it, not listed in the sidebar)
        23 => ['gds', 'galileo-distribution-list', 'Galileo Distribution List', 31, '0', '1', 'Galileo_Distribution_List'],
        22 => ['gds', 'sabre-distribution-list', 'Sabre Distribution List', 32, '0', '1', 'Sabre_Distribution_List'],
        21 => ['gds', 'worldspan-distribution-list', 'Worldspan Distribution List', 33, '0', '1', 'Worldspan_Distribution_List'],
        // legacy pages the new site never showed: kept, but unpublished until reviewed in the admin
        18 => ['gds', 'multi-property-booking-engine', 'Multi-Property Booking Engine', 40, '1', '0', null],
        20 => ['gds', 'channel-management', 'Channel Management (old)', 41, '0', '0', null],
    ];

    /** Pages the Next.js site has that have no row yet: static key => [seo url, title, menu label, sort, show in menu]. */
    private const NEW_ROWS = [
        'internet_distribution_system' => ['internet-distribution-system', 'Internet Distribution System', 'Internet Distribution', 4, '1'],
        'Amadeus_Distribution_List' => ['amadeus-distribution-list', 'Amadeus Distribution List', 'Amadeus Distribution List', 30, '0'],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('tbl_gds_pages')) {
            return;
        }

        if (!Schema::hasTable(self::BACKUP)) {
            DB::statement('CREATE TABLE '.self::BACKUP.' AS SELECT * FROM tbl_gds_pages');
        }

        $columns = [
            'fld_menu_label' => fn (Blueprint $t) => $t->string('fld_menu_label', 100)->nullable()->after('fld_title'),
            'fld_heading' => fn (Blueprint $t) => $t->string('fld_heading', 255)->nullable()->after('fld_menu_label'),
            'fld_subtitle' => fn (Blueprint $t) => $t->string('fld_subtitle', 255)->nullable()->after('fld_heading'),
            'fld_seo_url' => fn (Blueprint $t) => $t->string('fld_seo_url', 150)->nullable()->index()->after('fld_subtitle'),
            'fld_section' => fn (Blueprint $t) => $t->string('fld_section', 20)->default('footer')->index()->after('fld_seo_url'),
            'fld_show_in_menu' => fn (Blueprint $t) => $t->char('fld_show_in_menu', 1)->default('1')->after('fld_section'),
            'fld_sort_order' => fn (Blueprint $t) => $t->integer('fld_sort_order')->default(0)->after('fld_show_in_menu'),
            'fld_image' => fn (Blueprint $t) => $t->string('fld_image', 255)->nullable()->after('fld_description'),
            'fld_metatitle' => fn (Blueprint $t) => $t->string('fld_metatitle', 255)->nullable()->after('fld_image'),
            'fld_metadesc' => fn (Blueprint $t) => $t->text('fld_metadesc')->nullable()->after('fld_metatitle'),
            'fld_metakeyword' => fn (Blueprint $t) => $t->text('fld_metakeyword')->nullable()->after('fld_metadesc'),
            'fld_webpublish' => fn (Blueprint $t) => $t->char('fld_webpublish', 1)->default('1')->after('fld_metakeyword'),
        ];
        foreach ($columns as $name => $add) {
            if (!Schema::hasColumn('tbl_gds_pages', $name)) {
                Schema::table('tbl_gds_pages', $add);
            }
        }

        $static = $this->staticPages();

        foreach (self::ROWS as $id => [$section, $slug, $label, $sort, $inMenu, $publish, $key]) {
            $data = [
                'fld_section' => $section,
                'fld_seo_url' => $slug,
                'fld_menu_label' => $label,
                'fld_sort_order' => $sort,
                'fld_show_in_menu' => $inMenu,
                'fld_webpublish' => $publish,
            ];
            if ($key && isset($static[$key])) {
                $data['fld_heading'] = $static[$key]['title'];
                $data['fld_subtitle'] = $static[$key]['subtitle'] ?: null;
                $data['fld_description'] = $static[$key]['html'];
            }
            DB::table('tbl_gds_pages')->where('fld_id', $id)->update($data);
        }

        foreach (self::NEW_ROWS as $key => [$slug, $title, $label, $sort, $inMenu]) {
            if (!isset($static[$key]) || DB::table('tbl_gds_pages')->where('fld_seo_url', $slug)->exists()) {
                continue;
            }
            DB::table('tbl_gds_pages')->insert([
                'fld_title' => $title,
                'fld_menu_label' => $label,
                'fld_heading' => $static[$key]['title'],
                'fld_subtitle' => $static[$key]['subtitle'] ?: null,
                'fld_seo_url' => $slug,
                'fld_section' => 'gds',
                'fld_show_in_menu' => $inMenu,
                'fld_sort_order' => $sort,
                'fld_description' => $static[$key]['html'],
                'fld_status' => '0',
                'fld_webpublish' => '1',
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_gds_pages')) {
            return;
        }

        if (Schema::hasTable(self::BACKUP)) {
            foreach (DB::table(self::BACKUP)->get(['fld_id', 'fld_description']) as $row) {
                DB::table('tbl_gds_pages')->where('fld_id', $row->fld_id)->update(['fld_description' => $row->fld_description]);
            }
            $slugs = array_column(self::NEW_ROWS, 0);
            DB::table('tbl_gds_pages')->whereIn('fld_seo_url', $slugs)->whereNotIn('fld_id', DB::table(self::BACKUP)->pluck('fld_id'))->delete();
        }

        $drop = array_values(array_filter(
            ['fld_menu_label', 'fld_heading', 'fld_subtitle', 'fld_seo_url', 'fld_section', 'fld_show_in_menu', 'fld_sort_order',
                'fld_image', 'fld_metatitle', 'fld_metadesc', 'fld_metakeyword', 'fld_webpublish'],
            fn ($c) => Schema::hasColumn('tbl_gds_pages', $c)
        ));
        if ($drop) {
            Schema::table('tbl_gds_pages', fn (Blueprint $t) => $t->dropColumn($drop));
        }
    }

    private function staticPages(): array
    {
        $file = database_path('data/gds_pages_static.json');

        $pages = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];

        // the table is latin1: store anything outside ASCII as HTML entities (en dash, curly quotes, ...)
        $ascii = fn ($s) => mb_encode_numericentity((string) $s, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
        foreach ($pages as &$page) {
            foreach (['title', 'subtitle', 'html'] as $k) {
                $page[$k] = $ascii($page[$k] ?? '');
            }
        }

        return $pages;
    }
};
