<?php
if (!defined('ABSPATH')) exit;

class Final_Gear_Auto_Shortcode {
    public function __construct() {
        add_shortcode('final_gear_cars', [$this, 'render_grid']);
        // Backward-compat aliases so existing pages keep working.
        add_shortcode('final_gear_car_grid', [$this, 'render_grid']);
        add_shortcode('spartan_car_grid', [$this, 'render_grid']);
    }

    public function render_grid() {
        $query = new WP_Query([
            'post_type' => 'final_gear_auto',
            'posts_per_page' => 6,
        ]);

        if (!$query->have_posts()) return '';

        $icons = get_option('final_gear_svg_icons', []);
        
        ob_start();
        ?>
        <div class="final-gear-shortcode-wrap">
            <div class="final-gear-shortcode-grid">
                <?php while ($query->have_posts()) : $query->the_post(); 
                    $price = get_field('price');
                    
                    include FINAL_GEAR_AUTO_PATH . 'templates/partials/card-shortcode.php';
                    endwhile; wp_reset_postdata(); 
                ?>
            </div>
            <div class="view-all-wrap">
                <a href="<?php echo get_post_type_archive_link('final_gear_auto'); ?>" class="view-all-btn"><?php echo esc_html(fg_opt('cards_viewall_text', 'View All Vehicles')); ?></a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}