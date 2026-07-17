<?php
/**
 * Car Comparison System
 * Add this code to your theme's functions.php
 */

class Final_Gear_Auto_Compare {
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'final_gear_compare_enqueue_scripts']);
        add_action('wp_ajax_final_gear_get_compare_data', [$this, 'final_gear_get_compare_data']);
        add_action('wp_ajax_nopriv_final_gear_get_compare_data', [$this, 'final_gear_get_compare_data']);
        add_shortcode('final_gear_compare', [$this, 'final_gear_compare_table_shortcode']);
        // Backward-compat aliases for the old shortcode tags.
        add_shortcode('final_gear_compare_table', [$this, 'final_gear_compare_table_shortcode']);
        add_shortcode('spartan_compare_table', [$this, 'final_gear_compare_table_shortcode']);
        add_action('wp_footer', [$this, 'final_gear_floating_compare_button']);

        // Make sure the front-end "Compare Cars" page (with the shortcode) exists.
        add_action('init', [$this, 'final_gear_ensure_compare_page']);
    }

    /**
     * Ensure a published page with the [final_gear_compare_table] shortcode exists.
     *
     * The floating compare button links to this page; without it the user only
     * ever sees the car cards and never the comparison table. We store the page
     * ID in an option so the URL always resolves, even if the slug is changed.
     */
    public function final_gear_ensure_compare_page() {
        $page_id = (int) get_option('final_gear_compare_page_id');

        // Already tracked and still valid? Nothing to do.
        if ($page_id && get_post_status($page_id) === 'publish') {
            return;
        }

        // Re-use an existing page that already has our slug or shortcode.
        $existing = get_page_by_path('compare');
        if (!$existing) {
            $found = get_posts([
                'post_type'      => 'page',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                's'              => '[final_gear_compare',
            ]);
            $existing = !empty($found) ? $found[0] : null;
        }

        if ($existing) {
            update_option('final_gear_compare_page_id', $existing->ID);
            return;
        }

        // Create it.
        $new_id = wp_insert_post([
            'post_title'   => 'Compare Cars',
            'post_name'    => 'compare',
            'post_content' => '[final_gear_compare]',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ]);

        if ($new_id && !is_wp_error($new_id)) {
            update_option('final_gear_compare_page_id', $new_id);
        }
    }

    /**
     * Resolve the front-end compare page URL, with safe fallbacks.
     */
    public function final_gear_get_compare_page_url() {
        $page_id = (int) get_option('final_gear_compare_page_id');
        if ($page_id && get_post_status($page_id) === 'publish') {
            return get_permalink($page_id);
        }

        $page = get_page_by_path('compare');
        if ($page) {
            return get_permalink($page->ID);
        }

        // Last resort so the button is never an empty/false URL.
        return home_url('/compare/');
    }

// Enqueue scripts and styles
function final_gear_compare_enqueue_scripts() {
    wp_enqueue_style('final-gear-compare-css', FINAL_GEAR_AUTO_URL . 'assets/css/compare.css', array(), '2.1.0');
    wp_enqueue_script('final-gear-compare-js', FINAL_GEAR_AUTO_URL . 'assets/js/compare.js', array('jquery'), '1.2.0', true);
    
    wp_localize_script('final-gear-compare-js', 'finalGearCompare', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('final_gear_compare_nonce'),
        'comparePageUrl' => $this->final_gear_get_compare_page_url(),
        'archiveUrl' => get_post_type_archive_link('final_gear_auto'),
        'maxCompare' => 3,
        'currency' => array(
            'symbol' => fg_currency(),
            'pos'    => get_option('final_gear_currency_pos', 'before'),
        ),
        'text' => array(
            'addCar'      => fg_opt('compare_addcar_text', 'Add Car to Compare'),
            'viewDetails' => fg_opt('compare_viewdetails', 'View Details'),
        ),
    ));
}


// AJAX handler to get compare data
function final_gear_get_compare_data() {
    check_ajax_referer('final_gear_compare_nonce', 'nonce');
    
    $post_ids = isset($_POST['post_ids']) ? array_map('intval', $_POST['post_ids']) : array();
    
    if (empty($post_ids)) {
        wp_send_json_error('No posts to compare');
    }
    
    $compare_data = array();
    
    foreach ($post_ids as $post_id) {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'final_gear_auto') {
            continue;
        }
        
        $brands = wp_get_post_terms($post_id, 'brand');
        $brand_name = !empty($brands) ? $brands[0]->name : '';
        
        $compare_data[$post_id] = array(
            'id' => $post_id,
            'title' => get_the_title($post_id),
            'brand' => $brand_name,
            'image' => get_the_post_thumbnail_url($post_id, 'medium'),
            'permalink' => get_permalink($post_id),
            'fields' => array(
                'body' => get_field('body', $post_id),
                'package' => get_field('package', $post_id),
                'mileage' => get_field('mileage', $post_id),
                'grade' => get_field('grade', $post_id),
                'year' => get_field('year', $post_id),
                'fuel_type' => get_field('fuel_type', $post_id),
                'engine' => get_field('engine', $post_id),
                'transmission' => get_field('transmission', $post_id),
                'drive' => get_field('drive', $post_id),
                'ext_color' => get_field('ext_color', $post_id),
                'int_color' => get_field('int_color', $post_id),
                'wheel_size' => get_field('wheel_size', $post_id),
                'full_weight' => get_field('full_weight', $post_id),
                'seats' => get_field('seats', $post_id),
                'horsepower' => get_field('horsepower', $post_id),
                'fuel_capacity' => get_field('fuel_capacity', $post_id),
                'ground_clearance' => get_field('ground_clearance', $post_id),
                'vin' => get_field('vin', $post_id),
                'steering' => get_field('steering', $post_id),
                'stock_status' => get_field('stock_status', $post_id),
                'price' => get_field('price', $post_id),
            )
        );
    }
    
    wp_send_json_success($compare_data);
}


// Shortcode for compare table
function final_gear_compare_table_shortcode() {
    $header_label = esc_html(fg_opt('compare_header_label', 'Compare Cars'));
    $add_label    = esc_html(fg_opt('compare_addcar_text', 'Add Car to Compare'));
    ob_start();
    ?>
    <div class="final-gear-compare-wrapper">
        <div class="compare-container">
            <div class="compare-table-wrapper">
                <table class="compare-table">
                    <thead>
                        <tr>
                            <th class="field-label-col"><?php echo $header_label; ?></th>
                            <?php for ($slot = 1; $slot <= 3; $slot++) : ?>
                            <th class="compare-col" data-col="<?php echo $slot; ?>">
                                <div class="compare-car-header" id="car-slot-<?php echo $slot; ?>">
                                    <button class="add-car-btn" data-slot="<?php echo $slot; ?>">
                                        <span class="plus-icon">+</span>
                                        <?php echo $add_label; ?>
                                    </button>
                                </div>
                            </th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $field_labels = array(
                            'body' => 'Body Type',
                            'package' => 'Package',
                            'mileage' => 'Mileage',
                            'grade' => 'Grade',
                            'year' => 'Year',
                            'fuel_type' => 'Fuel Type',
                            'engine' => 'Engine',
                            'transmission' => 'Transmission',
                            'drive' => 'Drive Type',
                            'ext_color' => 'Exterior Color',
                            'int_color' => 'Interior Color',
                            'wheel_size' => 'Wheel Size',
                            'full_weight' => 'Weight',
                            'seats' => 'Seats',
                            'horsepower' => 'Horsepower',
                            'fuel_capacity' => 'Fuel Capacity',
                            'ground_clearance' => 'Ground Clearance',
                            'vin' => 'VIN',
                            'steering' => 'Steering',
                            'stock_status' => 'Stock Status',
                        );
                        
                        foreach ($field_labels as $field => $label) :
                        ?>
                        <tr data-field="<?php echo esc_attr($field); ?>">
                            <td class="field-label"><?php echo esc_html($label); ?></td>
                            <td class="field-value" data-slot="1">-</td>
                            <td class="field-value" data-slot="2">-</td>
                            <td class="field-value" data-slot="3">-</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}


// Update compare button to check if already in comparison
function final_gear_compare_button($post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    ob_start();
    ?>
    <button class="compare-btn" data-post-id="<?php echo esc_attr($post_id); ?>">
        <span class="compare-icon">⚖</span>
        <span class="compare-text"><?php echo esc_html(fg_opt('compare_btn_text', 'Compare')); ?></span>
        <span class="compared-text" style="display:none;"><?php echo esc_html(fg_opt('compare_btn_added', 'Compared')); ?></span>
    </button>
    <?php
    return ob_get_clean();
}

// Floating compare button
function final_gear_floating_compare_button() {
    ?>
    <div class="floating-compare-btn" id="floating-compare" style="display: none;">
        <span class="compare-count">0</span>
        <span class="compare-label"><?php echo esc_html(fg_opt('compare_float_label', 'Compare')); ?></span>
    </div>
    <?php
}

}