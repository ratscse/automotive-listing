<?php
if (!defined('ABSPATH')) exit;

class Final_Gear_Auto_Frontend {
    public function __construct() {
        add_filter('the_content', [$this, 'render_final_gear_template']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_filter('archive_template', [$this, 'load_archive_template']);
        add_filter('template_include', [$this, 'load_archive_template']);
        add_action('widgets_init', [$this, 'register_sidebar_area']);
    }

    /**
     * Register the single-car-page sidebar so any WordPress widget/block can be
     * dropped into it via Appearance → Widgets or the Customizer.
     */
    public function register_sidebar_area() {
        register_sidebar([
            'name'          => __('Final Gear — Car Sidebar', 'final-gear-auto-bd'),
            'id'            => 'final_gear_single_sidebar',
            'description'   => __('Widgets shown in the single car page sidebar, below the contact box.', 'final-gear-auto-bd'),
            'before_widget' => '<div id="%1$s" class="sidebar-box fg-widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h4 class="fg-widget-title">',
            'after_title'   => '</h4>',
        ]);
    }

    public function render_final_gear_template($content) {
        if (!is_singular('final_gear_auto')) return $content;

        ob_start();
        $this->render_styles();
        ?>
        <div class="final-gear-wrapper">
            <div class="final-gear-top-row">
                <div class="final-gear-title-area">
                    <?php
                        $brand_terms = get_the_terms(get_the_ID(), 'brand');

                        if (!empty($brand_terms) && !is_wp_error($brand_terms)) :
                            $brand = $brand_terms[0]; 
                            ?>
                            <span class="final-gear-brand">
                                <?php echo esc_html(fg_opt('single_brand_prefix', 'Model: ') . $brand->name); ?>
                            </span>
                            <?php
                        endif;
                        ?>
                </div>
                <div class="final-gear-price-tag">
                    <?php
                    $price = get_field('price');
                    echo esc_html(fg_opt('single_price_prefix', 'Asking Price: ')) . ($price ? esc_html(fg_price($price)) : esc_html(fg_opt('single_price_contact', 'Contact for Price')));
                    ?>
                </div>

                <button class="compare-btn sc-compare-btn" data-post-id="<?php echo get_the_ID(); ?>">
                <span class="compare-icon">⚖</span>
                <span class="compare-text"><?php echo esc_html(fg_opt('compare_btn_text', 'Compare')); ?></span>
                <span class="compared-text" style="display:none;"><?php echo esc_html(fg_opt('compare_btn_added', 'Compared')); ?></span>
            </button>
            </div>
            <div class="final-gear-layout">
                <div class="final-gear-main">
                    <?php $this->render_gallery(); ?>

                    <h3 class="section-title"><?php echo esc_html(fg_opt('single_title_specs', 'Car Specifications')); ?></h3>
                    <div class="final-gear-grid-3">
                        <?php $this->render_specs(); ?>
                    </div>

                    <h3 class="section-title"><?php echo esc_html(fg_opt('single_title_safety', 'Safety Features')); ?></h3>
                    <div class="final-gear-grid-3">
                        <?php $this->render_safety_features(); ?>
                    </div>

                    <h3 class="section-title"><?php echo esc_html(fg_opt('single_title_features', 'Features')); ?></h3>
                    <div class="final-gear-grid-1">
                        <?php $this->render_features(); ?>
                    </div>

                    <h3 class="section-title"><?php echo esc_html(fg_opt('single_title_desc', 'Description')); ?></h3>
                    <div class="final-gear-description"><?php echo $content; ?></div>
                </div>

                <aside class="final-gear-sidebar">
                    <div class="final-gear-sticky">
                        <div class="sidebar-box inquiry-box">
                            <h4><?php echo esc_html(fg_opt('single_contact_head', 'Contact Now')); ?></h4>
                            <?php echo do_shortcode(fg_opt('contact_shortcode', '[forminator_form id="159"]')); ?>
                        </div>
                        <?php if (is_active_sidebar('final_gear_single_sidebar')) : ?>
                            <div class="fg-widget-area">
                                <?php dynamic_sidebar('final_gear_single_sidebar'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function render_specs() {
        $fields = ['body', 'package','mileage_km', 'grade', 'year', 'fuel_type', 'engine','transmission', 'variant_trim', 'ext_color', 
        'int_color', 'wheel_size', 'full_weight', 'seats', 'horsepower', 'fuel_capacity', 'ground_clearance', 'location_eta',
        'vin', 'steering', 'stock_status'];
        $icons = get_option('final_gear_svg_icons', []);
        
        foreach ($fields as $field_name) {
            $value = get_field($field_name);
            if ($value) {
                $icon_id = isset($icons[$field_name]) ? $icons[$field_name] : false;
                echo '<div class="grid-item">';
                
                // Render SVG Icon
                if ($icon_id) {
                    $icon_url = wp_get_attachment_url($icon_id);
                    if ($icon_url) {
                        echo '<img src="' . esc_url($icon_url) . '" class="final-gear-svg-icon" alt="' . esc_attr($field_name) . '" width="50px">';
                    }
                }

                echo '<div class="item-text">';
                echo '<small>' . ucwords(str_replace('_', ' ', $field_name)) . '</small>';
                echo '<span>' . esc_html($value) . '</span>';
                echo '</div></div>';
            }
        }
    }

    private function render_safety_features() {
        $features = get_field('safety_features');
        if ($features) {
            foreach ($features as $feature) {
                echo '<div class="grid-item feature-pill">';
                echo '<span class="dashicons dashicons-yes"></span>' . esc_html($feature);
                echo '</div>';
            }
        }
    }

    private function render_features() {
        $features = get_field('car_features'); 

        if ($features && is_array($features)) {
            echo '<div class="final-gear-features-container">';
            echo '<ul class="final-gear-features-grid-list">';
            foreach ($features as $feature) {
                echo '<li><span class="dashicons dashicons-yes"></span>' . esc_html($feature) . '</li>';
            }
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<p class="no-data">' . __('No specific features listed.', 'final-gear-auto-bd') . '</p>';
        }
    }

    private function render_gallery() {
        $current_post_id = get_the_ID();
        
        // ১. ফিচারড ইমেজ ইউআরএল নিন
        $featured_img = get_the_post_thumbnail_url($current_post_id, 'full');
        
        // ২. মেটা ফিল্ড থেকে গ্যালারি ইমেজ আইডিগুলো নিন
        $image_ids_raw = get_post_meta($current_post_id, '_car_gallery', true);
        $gallery_imgs = [];
        
        if ($image_ids_raw) {
            $ids = explode(',', $image_ids_raw);
            foreach ($ids as $id) {
                $img_url = wp_get_attachment_url($id);
                if ($img_url) {
                    $gallery_imgs[] = $img_url;
                }
            }
        }

        // ৩. ফিচারড ইমেজ এবং গ্যালারি ইমেজ একসাথে করুন
        $all_images = [];
        if ($featured_img) {
            $all_images[] = $featured_img;
        }
        // গ্যালারি ইমেজগুলো যুক্ত করুন (ফিচারড ইমেজের ডুপ্লিকেট এড়াতে চাইলে array_unique করতে পারেন)
        $all_images = array_merge($all_images, $gallery_imgs);
        $total_images = count($all_images);
        ?>

        <div class="relative mb-5 lg:mb-8">

    <!-- Mobile View - Single Image with Count -->
    <div class="sm:hidden relative overflow-hidden h-80">
        <?php if (!empty($all_images)): ?>
            <div class="w-full h-full relative">
                <a href="<?php echo esc_url($all_images[0]); ?>" data-fancybox="product-gallery" class="block h-full w-full">
                    <img src="<?php echo esc_url($all_images[0]); ?>" 
                         alt="Car Image" 
                         class="h-full w-full object-cover rounded-xl">
                    
                    <!-- Image count overlay -->
                    <?php if($total_images > 1): ?>
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <div class="bg-black/60 text-white px-4 py-2 rounded-lg text-lg font-semibold">
                                +<?php echo $total_images - 1; ?> Photos
                            </div>
                        </div>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Hidden images for Fancybox gallery -->
            <?php foreach (array_slice($all_images, 1) as $image_url): ?>
                <a href="<?php echo esc_url($image_url); ?>" data-fancybox="product-gallery" class="hidden"></a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="w-full h-full flex items-center justify-center bg-slate-200 rounded-xl">
                No images available
            </div>
        <?php endif; ?>
    </div>

    <!-- Desktop Carousel (unchanged) -->
    <div class="hidden sm:grid single-property-image-slider grid h-[350px] grid-cols-4 sm:gap-2.5">
        <?php if (!empty($all_images)): ?>
            <?php foreach ($all_images as $index => $image_url): ?>
                <div class="f-carousel__slide overflow-hidden rounded-xl bg-slate-200 
                            <?php echo $index === 0 ? 'first:col-span-2 first:sm:row-span-2' : ''; ?>
                            <?php echo $index > 4 ? 'sm:hidden' : ''; ?>">
                    <a href="<?php echo esc_url($image_url); ?>" 
                       data-fancybox="product-gallery"
                       class="relative block h-full w-full">
                        <img alt="Car Image" 
                             loading="lazy" 
                             width="630" 
                             height="641" 
                             class="h-full w-full object-cover object-center gallery-img rounded-xl" 
                             src="<?php echo esc_url($image_url); ?>">

                        <?php if ($index === 4 && $total_images > 5): ?>
                            <div class="absolute inset-0 flex items-center justify-center bg-black/60 text-white text-lg font-semibold">
                                +<?php echo $total_images - 5; ?> Photos
                            </div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="f-carousel__slide overflow-hidden rounded-xl bg-slate-200 col-span-2 sm:row-span-2 flex items-center justify-center">
                No images available
            </div>
        <?php endif; ?>
    </div>
</div>
        <?php
    }

    private function render_styles() {
        ?>
        <style>
            
        </style>
        <?php
    }

    public function enqueue_assets() {

        $plugin_version = '1.3';
        wp_enqueue_style(
            'final-gear-auto-bd-style',
            plugin_dir_url(__FILE__) . '../assets/css/style.css',
            [],
            $plugin_version
        );

        wp_enqueue_script(
            'final-gear-settings-js', 
            plugins_url('assets/js/settings.js', FINAL_GEAR_AUTO_PATH . 'final-gear-auto-bd.php'), 
            ['jquery', 'media-upload'], 
            '1.1.0', true
        );


        // Fancybox CSS (v5)
        wp_enqueue_style(
            'fancybox-css',
            'https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css',
            [],
            '5.0.0'
        );

        // Fancybox JS (v5)
        wp_enqueue_script(
            'fancybox-js',
            'https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js',
            [],
            '5.0.0',
            true
        );

        // Inline initialization script, runs after Fancybox JS
        wp_add_inline_script(
            'fancybox-js',
            'document.addEventListener("DOMContentLoaded", function () {
                if (typeof Fancybox !== "undefined") {
                    Fancybox.bind("[data-fancybox=\'product-gallery\']", {
                        Thumbs: true,
                        Toolbar: { display: ["zoom","close"] }
                    });
                }
            });'
        );

    }

    /**
     * Load custom archive template for final_gear_auto post type
     */
    public function load_archive_template($template) {
        if (is_post_type_archive('final_gear_auto')) {
            $plugin_template = FINAL_GEAR_AUTO_PATH . 'templates/archive-final_gear_auto.php';
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        return $template;
    }

    
}


