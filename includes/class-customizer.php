<?php
if (!defined('ABSPATH')) exit;

/**
 * Global helper so templates can fetch a Customizer value with a fallback.
 */
function fg_opt($key, $default = '') {
    return Final_Gear_Auto_Customizer::get($key, $default);
}

/**
 * WordPress Customizer integration for Final Gear Auto.
 *
 * Adds a "Final Gear Auto" panel with separate sections for Cards, the Single
 * Car page, the Compare table and the Compare button/bar. Every visible label
 * and colour (including hover states) is configurable. Colours update live via
 * postMessage; text changes refresh the preview.
 */
class Final_Gear_Auto_Customizer {

    const OPT = 'final_gear_customizer';

    public function __construct() {
        add_action('customize_register', [$this, 'register']);
        add_action('wp_head', [$this, 'output_css'], 30);
        add_action('customize_preview_init', [$this, 'enqueue_preview_js']);
    }

    /**
     * Read a single customizer value (stored in one serialized option).
     */
    public static function get($key, $default = '') {
        $opts = get_option(self::OPT, []);
        if (is_array($opts) && isset($opts[$key]) && $opts[$key] !== '') {
            return $opts[$key];
        }
        return $default;
    }

    /**
     * Like get(), but an explicitly-saved empty string is honoured (used for
     * optional labels that can be cleared to hide them).
     */
    public static function get_raw($key, $default = '') {
        $opts = get_option(self::OPT, []);
        return (is_array($opts) && isset($opts[$key])) ? $opts[$key] : $default;
    }

    /**
     * Colour controls: section => [ key => [label, default, css-var] ].
     */
    private function color_schema() {
        return [
            'hero' => [
                'hero_overlay'   => ['Overlay color', '#0f172a', '--fg-hero-overlay'],
                'hero_title'     => ['Title text', '#ffffff', '--fg-hero-title'],
                'hero_text'      => ['Subtitle text', '#e5e7eb', '--fg-hero-text'],
                'hero_accent'    => ['Accent (dots / arrows)', '#38bdf8', '--fg-hero-accent'],
                'hero_btn_bg'    => ['Button background', '#2563eb', '--fg-hero-btn-bg'],
                'hero_btn_text'  => ['Button text', '#ffffff', '--fg-hero-btn-text'],
                'hero_btn_hbg'   => ['Button hover background', '#1e3a8a', '--fg-hero-btn-hover-bg'],
                'hero_btn_htext' => ['Button hover text', '#ffffff', '--fg-hero-btn-hover-text'],
            ],
            'cards' => [
                'cards_card_bg'       => ['Card background', '#ffffff', '--fg-card-bg'],
                'cards_card_border'   => ['Card border', '#e9edf2', '--fg-card-border'],
                'cards_title'         => ['Title text', '#0f172a', '--fg-card-title'],
                'cards_price_bg'      => ['Price badge background', '#2563eb', '--fg-card-price-bg'],
                'cards_price_text'    => ['Price badge text', '#ffffff', '--fg-card-price-text'],
                'cards_chip_bg'       => ['Spec chip background', '#f8fafc', '--fg-chip-bg'],
                'cards_chip_text'     => ['Spec chip value', '#0f172a', '--fg-chip-text'],
                'cards_chip_label'    => ['Spec chip label', '#64748b', '--fg-chip-label'],
                'cards_viewall_bg'    => ['"View All" background', '#2563eb', '--fg-viewall-bg'],
                'cards_viewall_color' => ['"View All" text', '#ffffff', '--fg-viewall-text'],
                'cards_viewall_hbg'   => ['"View All" hover background', '#1e3a8a', '--fg-viewall-hover-bg'],
                'cards_viewall_htext' => ['"View All" hover text', '#ffffff', '--fg-viewall-hover-text'],
            ],
            'single' => [
                'single_brand_bg'       => ['Brand pill background', '#eef4ff', '--fg-single-brand-bg'],
                'single_brand_text'     => ['Brand pill text', '#2563eb', '--fg-single-brand-text'],
                'single_price_bg'       => ['Price tag background', '#2563eb', '--fg-single-price-bg'],
                'single_price_text'     => ['Price tag text', '#ffffff', '--fg-single-price-text'],
                'single_title'          => ['Section title text', '#0f172a', '--fg-section-title'],
                'single_title_accent'   => ['Section title accent', '#2563eb', '--fg-section-accent'],
                'single_spec_bg'        => ['Spec box background', '#ffffff', '--fg-spec-bg'],
                'single_spec_border'    => ['Spec box border', '#e9edf2', '--fg-spec-border'],
                'single_spec_icon'      => ['Spec icon / accent', '#2563eb', '--fg-spec-icon'],
                'single_spec_text'      => ['Spec value text', '#0f172a', '--fg-spec-text'],
                'single_feature_bg'     => ['Feature pill background', '#f8fafc', '--fg-feature-bg'],
                'single_feature_text'   => ['Feature pill text', '#0f172a', '--fg-feature-text'],
            ],
            'compare' => [
                'compare_table_bg'      => ['Table background', '#ffffff', '--fg-cmp-table-bg'],
                'compare_border'        => ['Lines / borders', '#eef1f5', '--fg-cmp-border'],
                'compare_header_bg'     => ['Header row background', '#ffffff', '--fg-cmp-header-bg'],
                'compare_label'         => ['Field label text', '#64748b', '--fg-cmp-label'],
                'compare_value'         => ['Field value text', '#0f172a', '--fg-cmp-value'],
                'compare_row_hover'     => ['Row hover background', '#f8fafc', '--fg-cmp-row-hover'],
                'compare_cartitle'      => ['Car title text', '#0f172a', '--fg-cmp-cartitle'],
                'compare_price_bg'      => ['Car price background', '#eef4ff', '--fg-cmp-price-bg'],
                'compare_price_text'    => ['Car price text', '#2563eb', '--fg-cmp-price-text'],
                'compare_vd_bg'         => ['"View Details" background', '#f1f5f9', '--fg-cmp-viewdetails-bg'],
                'compare_vd_text'       => ['"View Details" text', '#2563eb', '--fg-cmp-viewdetails-text'],
                'compare_addbtn_bg'     => ['"Add Car" background', '#f8fafc', '--fg-cmp-addbtn-bg'],
                'compare_addbtn_border' => ['"Add Car" border', '#cbd5e1', '--fg-cmp-addbtn-border'],
                'compare_addbtn_text'   => ['"Add Car" text', '#64748b', '--fg-cmp-addbtn-text'],
                'compare_addbtn_hbg'    => ['"Add Car" hover background', '#eef4ff', '--fg-cmp-addbtn-hover-bg'],
                'compare_addbtn_htext'  => ['"Add Car" hover text', '#2563eb', '--fg-cmp-addbtn-hover-text'],
                'compare_remove_bg'     => ['Remove button background', '#ef4444', '--fg-cmp-remove-bg'],
                'compare_remove_text'   => ['Remove button icon', '#ffffff', '--fg-cmp-remove-text'],
            ],
            'button' => [
                'btn_bg'           => ['Compare button background', '#ffffff', '--fg-cmpbtn-bg'],
                'btn_text'         => ['Compare button text', '#2563eb', '--fg-cmpbtn-text'],
                'btn_border'       => ['Compare button border', '#2563eb', '--fg-cmpbtn-border'],
                'btn_hbg'          => ['Compare button hover bg', '#2563eb', '--fg-cmpbtn-hover-bg'],
                'btn_htext'        => ['Compare button hover text', '#ffffff', '--fg-cmpbtn-hover-text'],
                'btn_active_bg'    => ['Compare button "added" bg', '#2563eb', '--fg-cmpbtn-active-bg'],
                'btn_active_text'  => ['Compare button "added" text', '#ffffff', '--fg-cmpbtn-active-text'],
                'float_bg'         => ['Floating bar background', '#0f172a', '--fg-float-bg'],
                'float_text'       => ['Floating bar text', '#ffffff', '--fg-float-text'],
                'float_count_bg'   => ['Floating count background', '#2563eb', '--fg-float-count-bg'],
                'float_count_text' => ['Floating count text', '#ffffff', '--fg-float-count-text'],
            ],
            'filter' => [
                'filter_bg'           => ['Panel background', '#ffffff', '--fg-filter-bg'],
                'filter_border'       => ['Panel border', '#e9edf2', '--fg-filter-border'],
                'filter_title'        => ['Title text', '#0f172a', '--fg-filter-title'],
                'filter_input_bg'     => ['Field background', '#f8fafc', '--fg-filter-input-bg'],
                'filter_input_text'   => ['Field text', '#0f172a', '--fg-filter-input-text'],
                'filter_input_border' => ['Field border', '#e9edf2', '--fg-filter-input-border'],
                'filter_accent'       => ['Accent (focus / arrow / loader)', '#2563eb', '--fg-filter-accent'],
                'filter_reset_bg'     => ['"Clear All" background', '#2563eb', '--fg-filter-reset-bg'],
                'filter_reset_color'  => ['"Clear All" text', '#ffffff', '--fg-filter-reset-text'],
                'filter_reset_hbg'    => ['"Clear All" hover background', '#1e3a8a', '--fg-filter-reset-hover-bg'],
                'filter_reset_htext'  => ['"Clear All" hover text', '#ffffff', '--fg-filter-reset-hover-text'],
            ],
            'contact' => [
                'single_sidebar_bg'     => ['Box background', '#ffffff', '--fg-sidebar-bg'],
                'single_sidebar_border' => ['Box border', '#e9edf2', '--fg-sidebar-border'],
                'contact_heading'       => ['Heading text', '#0f172a', '--fg-contact-heading'],
            ],
        ];
    }

    /**
     * Text controls: section => [ key => [label, default] ].
     */
    private function text_schema() {
        return [
            'cards' => [
                'cards_viewall_text' => ['"View All" button', 'View All Vehicles'],
            ],
            'single' => [
                'single_brand_prefix'   => ['Brand prefix', 'Model: '],
                'single_price_prefix'   => ['Price prefix', 'Asking Price: '],
                'single_price_contact'  => ['No-price text', 'Contact for Price'],
                'single_title_specs'    => ['Specifications heading', 'Car Specifications'],
                'single_title_safety'   => ['Safety heading', 'Safety Features'],
                'single_title_features' => ['Features heading', 'Features'],
                'single_title_desc'     => ['Description heading', 'Description'],
            ],
            'compare' => [
                'compare_btn_text'     => ['Compare button label', 'Compare'],
                'compare_btn_added'    => ['Compare button (added)', 'Compared'],
                'compare_addcar_text'  => ['"Add Car" button', 'Add Car to Compare'],
                'compare_viewdetails'  => ['"View Details" link', 'View Details'],
                'compare_float_label'  => ['Floating bar label', 'Compare'],
                'compare_header_label' => ['Table header label', 'Compare Cars'],
            ],
            'filter' => [
                'filter_title_text'  => ['Title', 'Filter Vehicles'],
                'filter_reset_label' => ['"Clear All" button', 'Clear All'],
                'filter_loader_text' => ['Loading text', 'Searching...'],
            ],
            'contact' => [
                'single_contact_head' => ['Heading', 'Contact Now'],
                'contact_shortcode'   => ['Contact form shortcode', '[forminator_form id="159"]'],
            ],
        ];
    }

    public function register($wp) {
        $wp->add_panel('fg_auto', [
            'title'    => __('Final Gear Auto', 'final-gear-auto-bd'),
            'priority' => 30,
        ]);

        $sections = [
            'hero'    => __('Hero Slider', 'final-gear-auto-bd'),
            'cards'   => __('Cards', 'final-gear-auto-bd'),
            'single'  => __('Single Car Page', 'final-gear-auto-bd'),
            'compare' => __('Compare Table', 'final-gear-auto-bd'),
            'button'  => __('Compare Button & Bar', 'final-gear-auto-bd'),
            'filter'  => __('Filter Vehicles', 'final-gear-auto-bd'),
            'contact' => __('Sidebar / Contact', 'final-gear-auto-bd'),
        ];
        foreach ($sections as $id => $title) {
            $wp->add_section('fg_' . $id, [
                'title' => $title,
                'panel' => 'fg_auto',
            ]);
        }

        // Text controls first (so labels sit above colours within each section).
        foreach ($this->text_schema() as $section => $controls) {
            foreach ($controls as $key => $def) {
                $sid = self::OPT . '[' . $key . ']';
                $wp->add_setting($sid, [
                    'type'              => 'option',
                    'default'           => $def[1],
                    'transport'         => 'refresh',
                    'sanitize_callback' => 'sanitize_text_field',
                ]);
                $wp->add_control($sid, [
                    'label'    => $def[0],
                    'section'  => 'fg_' . $section,
                    'type'     => 'text',
                    'settings' => $sid,
                ]);
            }
        }

        // Colour controls.
        foreach ($this->color_schema() as $section => $controls) {
            foreach ($controls as $key => $def) {
                $sid = self::OPT . '[' . $key . ']';
                $wp->add_setting($sid, [
                    'type'              => 'option',
                    'default'           => $def[1],
                    'transport'         => 'postMessage',
                    'sanitize_callback' => 'sanitize_hex_color',
                ]);
                $wp->add_control(new WP_Customize_Color_Control($wp, $sid, [
                    'label'    => $def[0],
                    'section'  => 'fg_' . $section,
                    'settings' => $sid,
                ]));
            }
        }
    }

    /**
     * Emit the :root block that drives all the --fg-* element variables.
     * Always prints every variable (with its default) so the CSS that
     * references them never falls back to an undefined value.
     */
    public function output_css() {
        $lines = '';
        foreach ($this->color_schema() as $controls) {
            foreach ($controls as $key => $def) {
                $value = self::get($key, $def[1]);
                $lines .= '    ' . $def[2] . ': ' . $value . ";\n";
            }
        }
        echo "\n<style id=\"fg-customizer-css\">\n:root {\n" . $lines . "}\n</style>\n";
    }

    /**
     * Map every colour setting to its CSS variable so the preview JS can
     * update them live without a page refresh.
     */
    public function enqueue_preview_js() {
        wp_enqueue_script(
            'fg-customizer-preview',
            FINAL_GEAR_AUTO_URL . 'assets/js/customizer-preview.js',
            ['customize-preview', 'jquery'],
            '1.0.0',
            true
        );

        $map = [];
        foreach ($this->color_schema() as $controls) {
            foreach ($controls as $key => $def) {
                $map[$key] = $def[2];
            }
        }
        wp_localize_script('fg-customizer-preview', 'fgCustomizerMap', $map);
    }
}
