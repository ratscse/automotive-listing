<?php
if (!defined('ABSPATH')) exit;

/**
 * Currency symbol chosen in Settings (default Bangladeshi Taka).
 */
function fg_currency() {
    $sym = get_option('final_gear_currency', '৳');
    return $sym !== '' ? $sym : '৳';
}

/**
 * Format a price with the configured currency symbol + position.
 * Returns '' for empty values.
 */
function fg_price($amount) {
    if ($amount === '' || $amount === null) {
        return '';
    }
    $symbol = fg_currency();
    $number = number_format((float) $amount);
    $pos    = get_option('final_gear_currency_pos', 'before');
    return $pos === 'after' ? $number . $symbol : $symbol . $number;
}

class Final_Gear_Auto_Settings {

    /**
     * Color palette definition: option key => [label, CSS variable, default].
     * These map onto the --fg-* tokens declared in assets/css/compare.css.
     */
    private function color_fields() {
        return [
            'primary'      => ['Primary / Brand',     '--fg-primary',      '#2563EB'],
            'primary_dark' => ['Primary Dark',        '--fg-primary-dark', '#1E3A8A'],
            'accent'       => ['Accent',              '--fg-accent',       '#38BDF8'],
            'ink'          => ['Main Text',           '--fg-ink',          '#0F172A'],
            'muted'        => ['Secondary Text',      '--fg-muted',        '#64748B'],
            'surface'      => ['Surface / Background', '--fg-surface',      '#F8FAFC'],
        ];
    }

    public function __construct() {
        add_action('admin_menu', [$this, 'add_settings_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

        // Push the chosen palette to the front-end.
        add_action('wp_head', [$this, 'output_frontend_colors'], 20);
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'final-gear-settings') === false) {
            return;
        }

        wp_enqueue_media();

        // Native WordPress color picker for the palette fields.
        wp_enqueue_style('wp-color-picker');

        wp_enqueue_script(
            'final-gear-settings-js',
            plugins_url('assets/js/settings.js', FINAL_GEAR_AUTO_PATH . 'final-gear-auto-bd.php'),
            ['jquery', 'media-upload', 'wp-color-picker'],
            '1.2.0',
            true
        );
    }

    public function add_settings_menu() {
        add_submenu_page('edit.php?post_type=final_gear_auto', 'Final Gear Settings', 'Settings', 'manage_options', 'final-gear-settings', [$this, 'render_settings_page']);
    }

    public function register_settings() {
        register_setting('final_gear_settings_group', 'final_gear_svg_icons', [
            'sanitize_callback' => [$this, 'sanitize_svg_icons'],
        ]);

        register_setting('final_gear_settings_group', 'final_gear_colors', [
            'sanitize_callback' => [$this, 'sanitize_colors'],
        ]);

        register_setting('final_gear_settings_group', 'final_gear_currency', [
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '৳',
        ]);

        register_setting('final_gear_settings_group', 'final_gear_currency_pos', [
            'sanitize_callback' => [$this, 'sanitize_currency_pos'],
            'default'           => 'before',
        ]);
    }

    public function sanitize_currency_pos($value) {
        return $value === 'after' ? 'after' : 'before';
    }

    public function sanitize_svg_icons($input) {
        if (!is_array($input)) {
            return [];
        }

        $sanitized = [];
        foreach ($input as $key => $value) {
            if (!empty($value)) {
                $attachment_id = intval($value);
                // Verify attachment exists
                if (get_post($attachment_id)) {
                    $sanitized[$key] = $attachment_id;
                }
            }
        }
        return $sanitized;
    }

    public function sanitize_colors($input) {
        if (!is_array($input)) {
            return [];
        }

        $sanitized = [];
        foreach ($this->color_fields() as $key => $def) {
            if (!empty($input[$key])) {
                $color = sanitize_hex_color($input[$key]);
                if ($color) {
                    $sanitized[$key] = $color;
                }
            }
        }
        return $sanitized;
    }

    /**
     * Convert "#RRGGBB" to "r, g, b" for rgba() usage.
     */
    private function hex_to_rgb($hex) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6) {
            return '37, 99, 235';
        }
        return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
    }

    /**
     * Print a :root override so the saved palette re-skins the whole frontend.
     */
    public function output_frontend_colors() {
        $colors = get_option('final_gear_colors', []);
        if (empty($colors) || !is_array($colors)) {
            return;
        }

        $vars = [];
        foreach ($this->color_fields() as $key => $def) {
            $vars[$key] = !empty($colors[$key]) ? $colors[$key] : $def[2];
        }

        // Rebuild derived tokens from the chosen colors.
        $primary      = $vars['primary'];
        $primary_dark = $vars['primary_dark'];
        $accent       = $vars['accent'];
        $primary_rgb  = $this->hex_to_rgb($primary);

        $derived = [
            '--fg-grad'        => "linear-gradient(135deg, {$primary} 0%, {$primary_dark} 100%)",
            '--fg-grad-accent' => "linear-gradient(135deg, {$accent} 0%, {$primary} 100%)",
            '--fg-glow'        => "0 8px 22px rgba({$primary_rgb}, .32)",
        ];

        // Wrap everything in a single <style> block.
        $lines = '';
        foreach ($this->color_fields() as $key => $def) {
            $lines .= '    ' . $def[1] . ': ' . $vars[$key] . ";\n";
        }
        foreach ($derived as $var => $value) {
            $lines .= '    ' . $var . ': ' . $value . ";\n";
        }

        echo "\n<style id=\"final-gear-auto-colors\">\n:root {\n" . $lines . "}\n</style>\n";
    }

    public function render_settings_page() {
        $fields = ['body', 'package','mileage_km', 'grade', 'year', 'fuel_type', 'engine','transmission', 'drive', 'ext_color',
        'int_color', 'wheel_size', 'full_weight', 'seats', 'horsepower', 'fuel_capacity', 'ground_clearance', 'location_eta',
        'vin', 'steering', 'stock_status'];
        $icons  = get_option('final_gear_svg_icons', []);
        $colors = get_option('final_gear_colors', []);
        ?>
        <div class="wrap">
            <h1><?php _e('Final Gear Auto Settings', 'final-gear-auto-bd'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('final_gear_settings_group');
                $currency     = get_option('final_gear_currency', '৳');
                $currency_pos = get_option('final_gear_currency_pos', 'before');
                ?>

                <h2><?php _e('Currency', 'final-gear-auto-bd'); ?></h2>
                <p class="description"><?php _e('Symbol used for every price across the plugin (cards, single car page, comparison table).', 'final-gear-auto-bd'); ?></p>
                <table class="form-table">
                    <tr>
                        <th><?php _e('Currency symbol', 'final-gear-auto-bd'); ?></th>
                        <td>
                            <input type="text" name="final_gear_currency" value="<?php echo esc_attr($currency); ?>" class="regular-text" style="max-width:120px;" placeholder="৳">
                            <p class="description"><?php _e('e.g. ৳, $, €, £, ₹, Tk', 'final-gear-auto-bd'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th><?php _e('Symbol position', 'final-gear-auto-bd'); ?></th>
                        <td>
                            <select name="final_gear_currency_pos">
                                <option value="before" <?php selected($currency_pos, 'before'); ?>><?php _e('Before price (৳1,000)', 'final-gear-auto-bd'); ?></option>
                                <option value="after" <?php selected($currency_pos, 'after'); ?>><?php _e('After price (1,000৳)', 'final-gear-auto-bd'); ?></option>
                            </select>
                        </td>
                    </tr>
                </table>

                <h2><?php _e('Theme Colors', 'final-gear-auto-bd'); ?></h2>
                <p class="description"><?php _e('Customize the colors used across the car archive, cards, single car page and comparison table.', 'final-gear-auto-bd'); ?></p>
                <table class="form-table">
                    <?php foreach ($this->color_fields() as $key => $def) :
                        $value = !empty($colors[$key]) ? $colors[$key] : $def[2];
                    ?>
                        <tr>
                            <th><?php echo esc_html($def[0]); ?></th>
                            <td>
                                <input type="text"
                                       class="final-gear-color-field"
                                       name="final_gear_colors[<?php echo esc_attr($key); ?>]"
                                       value="<?php echo esc_attr($value); ?>"
                                       data-default-color="<?php echo esc_attr($def[2]); ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <h2><?php _e('Field Icons', 'final-gear-auto-bd'); ?></h2>
                <p class="description"><?php _e('Upload an SVG icon for each vehicle field.', 'final-gear-auto-bd'); ?></p>
                <table class="form-table">
                    <?php foreach ($fields as $field) :
                        $img_id = $icons[$field] ?? '';
                        $img_url = $img_id ? wp_get_attachment_url($img_id) : '';
                    ?>
                        <tr>
                            <th><?php echo ucwords(str_replace('_', ' ', $field)); ?></th>
                            <td>
                                <div class="svg-preview" style="display:inline-block; vertical-align:middle; margin-right:10px;">
                                    <?php if($img_url): ?><img src="<?php echo $img_url; ?>" width="30"><?php endif; ?>
                                </div>
                                <input type="hidden" name="final_gear_svg_icons[<?php echo $field; ?>]" value="<?php echo esc_attr($img_id); ?>">
                                <button type="button" class="upload-svg-btn button">Upload SVG</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
