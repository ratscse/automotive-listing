<?php
/**
 * Plugin Name: Final Gear Auto CPT
 * Plugin URI: https://digitaskills.com/final-gear-auto 
 * Description: Professional CPT for Final Gear Auto with secure Gallery Management.
 * Version: 1.1.0
 * Author: M A Shuab Ratan
 * Author URI: https://digitaskills.com
 * Text Domain: final-gear-auto-bd
*/

if (!defined('ABSPATH')) exit;

// Define Constants
define('FINAL_GEAR_AUTO_PATH', plugin_dir_path(__FILE__));
define('FINAL_GEAR_AUTO_URL', plugin_dir_url(__FILE__));

// Load Classes
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-post-type.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-gallery-admin.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-settings.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-frontend.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-shortcode.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-archive-filters.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-compare.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-customizer.php';
require_once FINAL_GEAR_AUTO_PATH . 'includes/class-hero.php';

class Final_Gear_Auto_Main {
    public function __construct() {
        
        add_action('init', [$this, 'maybe_migrate_legacy_data'], 1);

        // Initialize Registration
        new Final_Gear_Auto_Post_Type();

        // Initialize Admin Gallery Logic
        if (is_admin()) {
            new Final_Gear_Auto_Gallery_Admin();
        }

        new Final_Gear_Auto_Settings();
        new Final_Gear_Auto_Frontend();
        new Final_Gear_Auto_Shortcode();
        new Final_Gear_Auto_Archive_Filters();
        new Final_Gear_Auto_Compare();
        new Final_Gear_Auto_Customizer();
        new Final_Gear_Auto_Hero();

        // Register hooks
        add_filter('wp_handle_upload_prefilter', [$this, 'sanitize_svg']);
        add_filter('upload_mimes', [$this, 'allow_svg']);
    }

    /**
     *
     * Converts existing car posts (post_type) and copies saved options so that
     * nothing is lost after the rebrand. Idempotent: guarded by a flag option
     * and only ever runs the work once.
     */
    public function maybe_migrate_legacy_data() {
        if (get_option('final_gear_auto_migrated') === '1') {
            return;
        }

        global $wpdb;

        // 1. Convert existing car posts to the new post type.
        $wpdb->update(
            $wpdb->posts,
            ['post_type' => 'final_gear_auto'],
            ['post_type' => 'spartan_auto']
        );

        // 2. Copy saved options (only if a new value isn't already present).
        $option_map = [
            'spartan_svg_icons'       => 'final_gear_svg_icons',
            'spartan_colors'          => 'final_gear_colors',
            'spartan_compare_page_id' => 'final_gear_compare_page_id',
        ];
        foreach ($option_map as $old_key => $new_key) {
            if (get_option($new_key, null) === null) {
                $old_value = get_option($old_key, null);
                if ($old_value !== null) {
                    update_option($new_key, $old_value);
                }
            }
        }

        // 3. Force rewrite rules to rebuild for the new post type / archive slug.
        flush_rewrite_rules(false);

        update_option('final_gear_auto_migrated', '1');
    }

    /**
     * Security: Sanitize SVG on Upload
     */
    public function sanitize_svg($file) {

        if ($file['type'] === 'image/svg+xml') {

            $file_content = file_get_contents($file['tmp_name']);

            if (
                strpos($file_content, '<script') !== false ||
                strpos($file_content, 'onclick') !== false
            ) {
                $file['error'] = __('Security error: Malicious code detected in SVG.', 'final-gear-auto-bd');
            }
        }

        return $file;
    }

    /**
     * Allow SVG Uploads
     */
    public function allow_svg($mimes) {
        $mimes['svg'] = 'image/svg+xml';
        return $mimes;
    }
}

new Final_Gear_Auto_Main();