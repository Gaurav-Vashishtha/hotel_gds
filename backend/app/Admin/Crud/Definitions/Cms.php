<?php

namespace App\Admin\Crud\Definitions;

/**
 * Website content pages ("Manage Footer"): the portal footer pages and the GDS service pages,
 * all stored in tbl_gds_pages and served to the Next.js site by /api/v1/gds/pages.
 */
class Cms
{
    public const SECTIONS = [
        'footer' => 'Footer Page',
        'gds' => 'GDS Service Page',
    ];

    public static function definitions(): array
    {
        return [
            [
                'key' => 'gds-pages', 'title' => 'Footer & GDS Pages', 'singular' => 'Page', 'table' => 'tbl_gds_pages',
                'description' => 'Pages linked from the website footer and the GDS Services section. "Show in menu" adds the page to the footer links (footer pages) or the GDS sidebar menu (GDS pages), in sort order.',
                'status' => ['col' => 'fld_webpublish'],
                'insert_defaults' => ['fld_status' => '0'],
                'groups' => [
                    'page' => 'Page',
                    'content' => 'Content',
                    'seo' => 'SEO / Meta Tags',
                ],
                'fields' => [
                    ['name' => 'fld_title', 'label' => 'Page Title', 'required' => true, 'list' => true, 'group' => 'page', 'span' => 2],
                    ['name' => 'fld_section', 'label' => 'Section', 'type' => 'select', 'required' => true, 'list' => true, 'group' => 'page',
                        'options' => self::SECTIONS, 'default' => fn () => array_key_exists((string) request('section'), self::SECTIONS) ? request('section') : 'footer'],
                    ['name' => 'fld_menu_label', 'label' => 'Menu / Link Label', 'list' => true, 'group' => 'page',
                        'help' => 'Short text used for the footer link or GDS menu item. Leave blank to use the page title.'],
                    ['name' => 'fld_seo_url', 'label' => 'SEO URL', 'type' => 'slug', 'from' => 'fld_title', 'list' => true, 'group' => 'page',
                        'help' => 'Leave blank to generate it from the title. GDS pages are opened at this URL, e.g. channel-management-system.'],
                    ['name' => 'fld_sort_order', 'label' => 'Sort Order', 'type' => 'number', 'min' => 0, 'default' => 0, 'list' => true, 'group' => 'page'],
                    ['name' => 'fld_show_in_menu', 'label' => 'Show in footer / GDS menu', 'type' => 'radio', 'options' => Defs::yesNo(), 'default' => '1', 'group' => 'page'],

                    ['name' => 'fld_heading', 'label' => 'Page Heading (H1)', 'group' => 'content', 'span' => 2,
                        'help' => 'Optional. Shown at the top of the page instead of the title.'],
                    ['name' => 'fld_subtitle', 'label' => 'Sub Heading', 'group' => 'content', 'span' => 2],
                    ['name' => 'fld_image', 'label' => 'Banner Image (optional)', 'type' => 'image', 'list' => true, 'group' => 'content', 'folder' => 'uploads/gds_pages'],
                    ['name' => 'fld_description', 'label' => 'Page Content', 'type' => 'rich', 'group' => 'content', 'height' => 450],

                    ['name' => 'fld_metatitle', 'label' => 'Meta Title', 'group' => 'seo', 'span' => 2,
                        'help' => 'Browser tab / search result title. Leave blank to use "Page Title | HotelsGDS.com".'],
                    ['name' => 'fld_metadesc', 'label' => 'Meta Description', 'type' => 'textarea', 'group' => 'seo'],
                    ['name' => 'fld_metakeyword', 'label' => 'Meta Keywords', 'type' => 'textarea', 'group' => 'seo', 'help' => 'Comma separated.'],
                ],
                'filters' => [
                    ['key' => 'section', 'label' => 'Section', 'col' => 't.fld_section', 'options' => self::SECTIONS],
                ],
                'search' => ['t.fld_id', 't.fld_title', 't.fld_menu_label', 't.fld_seo_url'],
                'default_sort' => ['key' => 'fld_sort_order', 'dir' => 'asc'],
                'unique' => [['cols' => ['fld_seo_url'], 'message' => 'Another page already uses this SEO URL.']],
            ],
        ];
    }
}
