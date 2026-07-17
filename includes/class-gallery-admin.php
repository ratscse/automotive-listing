<?php
if (!defined('ABSPATH')) exit;

class Final_Gear_Auto_Gallery_Admin {
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_gallery_metabox']);
        add_action('save_post', [$this, 'save_gallery_data']);
        add_action('admin_footer', [$this, 'gallery_js']);
    }

    public function add_gallery_metabox() {
        add_meta_box(
            'final_gear_car_gallery',
            __('Image Gallery', 'final-gear-auto-bd'),
            [$this, 'render_gallery_html'],
            'final_gear_auto',
            'normal',
            'high'
        );
    }

    public function render_gallery_html($post) {
        // Add security nonce
        wp_nonce_field('final_gear_gallery_save', 'final_gear_gallery_nonce');
        
        $image_ids = get_post_meta($post->ID, '_car_gallery', true);
        ?>
        <div id="final_gear_gallery_wrapper">
            <ul class="final-gear-gallery-list">
                <?php
                if ($image_ids) {
                    $ids = explode(',', $image_ids);
                    foreach ($ids as $id) {
                        $img = wp_get_attachment_image_src($id, 'thumbnail');
                        if ($img) {
                            echo '<li data-id="'.esc_attr($id).'">
                                    <img src="'.esc_url($img[0]).'" />
                                    <a href="#" class="remove-item">×</a>
                                  </li>';
                        }
                    }
                }
                ?>
            </ul>
            <input type="hidden" name="car_gallery_ids" id="car_gallery_ids" value="<?php echo esc_attr($image_ids); ?>">
            <button type="button" class="button button-primary" id="final_gear_add_images">
                <?php _e('Add Gallery Images', 'final-gear-auto-bd'); ?>
            </button>
        </div>

        <style>
            .final-gear-gallery-list { display: flex; flex-wrap: wrap; gap: 10px; list-style: none; padding: 0; margin-bottom: 15px; }
            .final-gear-gallery-list li { position: relative; border: 2px solid #ddd; border-radius: 4px; padding: 4px; background: #fff; cursor: move; }
            .final-gear-gallery-list img { display: block; width: 100px; height: 100px; object-fit: cover; }
            .final-gear-gallery-list .remove-item { position: absolute; top: -8px; right: -8px; background: #ff4d4d; color: #fff; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 18px; text-decoration: none; font-weight: bold; font-size: 14px; }
        </style>
        <?php
    }

    public function save_gallery_data($post_id) {
        // Security checks
        if (!isset($_POST['final_gear_gallery_nonce']) || !wp_verify_nonce($_POST['final_gear_gallery_nonce'], 'final_gear_gallery_save')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        if (isset($_POST['car_gallery_ids'])) {
            update_post_meta($post_id, '_car_gallery', sanitize_text_field($_POST['car_gallery_ids']));
        }
    }

    public function gallery_js() {
        global $post_type;
        if ('final_gear_auto' !== $post_type) return;
        ?>
        <script>
        jQuery(document).ready(function($) {
            var frame;
            $('#final_gear_add_images').on('click', function(e) {
                e.preventDefault();
                if (frame) { frame.open(); return; }
                frame = wp.media({ title: 'Select Vehicle Images', button: { text: 'Add to Gallery' }, multiple: true });
                frame.on('select', function() {
                    var selections = frame.state().get('selection');
                    var ids = $('#car_gallery_ids').val() ? $('#car_gallery_ids').val().split(',') : [];
                    selections.each(function(attachment) {
                        attachment = attachment.toJSON();
                        if (ids.indexOf(attachment.id.toString()) === -1) {
                            ids.push(attachment.id);
                            $('.final-gear-gallery-list').append('<li data-id="' + attachment.id + '"><img src="' + attachment.sizes.thumbnail.url + '" /><a href="#" class="remove-item">×</a></li>');
                        }
                    });
                    $('#car_gallery_ids').val(ids.join(','));
                });
                frame.open();
            });

            $(document).on('click', '.remove-item', function(e) {
                e.preventDefault();
                var li = $(this).closest('li');
                var id = li.data('id').toString();
                var ids = $('#car_gallery_ids').val().split(',');
                ids = ids.filter(function(val) { return val !== id; });
                $('#car_gallery_ids').val(ids.join(','));
                li.remove();
            });
        });
        </script>
        <?php
    }
}