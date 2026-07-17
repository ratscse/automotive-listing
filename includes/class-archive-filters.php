<?php
if (!defined('ABSPATH')) exit;

class Final_Gear_Auto_Archive_Filters {
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_final_gear_filter', [$this, 'handle_filter']);
        add_action('wp_ajax_nopriv_final_gear_filter', [$this, 'handle_filter']);
    }

    public function enqueue_assets() {
        if (is_post_type_archive('final_gear_auto') || is_singular('final_gear_auto')) {
            wp_enqueue_script('final-gear-filter', plugin_dir_url(FINAL_GEAR_AUTO_PATH . 'final-gear-auto-bd.php') . 'assets/js/filter.js', ['jquery'], '1.2', true);
            wp_localize_script('final-gear-filter', 'final_gear_ajax', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('final_gear_filter_nonce')
            ]);
        }
    }

    public function handle_filter() {
        check_ajax_referer('final_gear_filter_nonce', 'nonce');

        $args = [
            'post_type'      => 'final_gear_auto',
            'posts_per_page' => 10,
            'paged'          => isset($_POST['page']) ? intval($_POST['page']) : 1,
            'meta_query'     => ['relation' => 'AND'],
            'orderby'        => 'date',
            'order'          => 'DESC'
        ];

        $filter_fields = ['fuel_type', 'price', 'mileage_km', 'variant_trim', 'year', 'ext_color'];
        foreach ($filter_fields as $field) {
            if (!empty($_POST[$field])) {
                $args['meta_query'][] = [
                    'key'     => $field,
                    'value'   => sanitize_text_field($_POST[$field]),
                    'compare' => '='
                ];
            }
        }

        $query = new WP_Query($args);
        ob_start();

        if ($query->have_posts()) :
            echo '<div class="final-gear-archive-grid">';
            while ($query->have_posts()) : $query->the_post();
                include FINAL_GEAR_AUTO_PATH . 'templates/partials/card-shortcode.php';
            endwhile;
            echo '</div>';
            
            if ($query->max_num_pages > 1) :
                echo '<div class="final-gear-pagination">';
                echo paginate_links([
                    'total'        => $query->max_num_pages,
                    'current'      => $args['paged'],
                    'type'         => 'list',
                    'prev_text'    => '«',
                    'next_text'    => '»',
                    'base'         => '#', // Stop it from creating real URLs
                    'format'       => '?paged=%#%',
                ]);
                echo '</div>';
            endif;
        else :
            echo '<div class="final-gear-no-results">
                    <h4>No Auto Found</h4>
                    <p>Try adjusting your filters or clearing them to see more vehicles.</p>
                  </div>';
        endif;

        wp_reset_postdata();
        $response = ob_get_clean();
        wp_send_json_success($response);
    }

    public static function render_filter_sidebar() {
        $fields = [
            'fuel_type'    => 'Fuel/Type',
            'mileage_km'   => 'Max Mileage',
            'variant_trim'   => 'Variant/Trim',
            'year'      => 'Year',
            'ext_color' => 'Exterior Color'
        ];
        
        // Get unique values for each field
        $field_values = [];
        foreach ($fields as $key => $label) {
            $field_values[$key] = self::get_unique_field_values($key);
        }
        
        ?>
        <div class="final-gear-filter-wrapper">
            <form id="final-gear-live-filter">
                <h3 class="filter-title"><?php echo esc_html(fg_opt('filter_title_text', 'Filter Vehicles')); ?></h3>
                <?php foreach ($fields as $key => $label) : ?>
                    <div class="filter-item">
                        <select name="<?php echo $key; ?>" class="ajax-input">
                            <option value=""><?php echo $label; ?></option>
                            <?php foreach ($field_values[$key] as $value) : ?>
                                <option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($value); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <button type="reset" id="reset-filter" class="filter-reset-btn"><?php echo esc_html(fg_opt('filter_reset_label', 'Clear All')); ?></button>
            </form>
            <div id="filter-loader" style="display:none;"><?php echo esc_html(fg_opt('filter_loader_text', 'Searching...')); ?></div>

        </div>
        <?php
    }
    
    private static function get_unique_field_values($field_name) {
        global $wpdb;
        
        $results = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} 
            WHERE meta_key = %s AND meta_value != '' 
            ORDER BY meta_value ASC",
            $field_name
        ));
        
        return $results ? $results : [];
    }
}