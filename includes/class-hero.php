<?php
if (!defined('ABSPATH')) exit;

/**
 * Aesthetic, lightweight hero slider built from manually-configured slides.
 *
 * - Shortcode: [final_gear_hero]  (place it anywhere; the Customizer updates it live)
 * - No slider library: ~2KB vanilla JS + small CSS, GPU-friendly transforms only.
 * - Each slide is configured in the Customizer: image upload, its own background
 *   colour, title, subtitle and a button (text + link).
 * - Many selectable entrance animations, autoplay, swipe, keyboard, reduced-motion.
 *
 * Shared colours/labels live in the Customizer option (class-customizer.php) for
 * instant live preview; per-slide content + structural options are registered here.
 */
class Final_Gear_Auto_Hero {

    /** How many slide slots to expose in the Customizer. */
    const MAX_SLIDES = 5;

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_shortcode('final_gear_hero', [$this, 'render']);
        add_action('customize_register', [$this, 'customize_register'], 11);
    }

    /** Allowed animation styles. */
    public static function animations() {
        return [
            'kenburns' => 'Ken Burns (zoom + pan)',
            'fade'     => 'Fade',
            'slide'    => 'Slide (horizontal)',
            'slide-up' => 'Slide up (vertical)',
            'zoom'     => 'Zoom in',
            'zoom-out' => 'Zoom out',
            'flip'     => '3D Flip',
            'blur'     => 'Blur in',
            'rotate'   => 'Rotate in',
            'reveal'   => 'Reveal (wipe)',
        ];
    }

    public function register_assets() {
        wp_register_style('fg-hero', FINAL_GEAR_AUTO_URL . 'assets/css/hero.css', [], '1.1.0');
        wp_register_script('fg-hero', FINAL_GEAR_AUTO_URL . 'assets/js/hero.js', [], '1.1.0', true);

        if (is_singular()) {
            $post = get_post();
            if ($post && has_shortcode($post->post_content, 'final_gear_hero')) {
                wp_enqueue_style('fg-hero');
                wp_enqueue_script('fg-hero');
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Customizer                                                          */
    /* ------------------------------------------------------------------ */

    public function customize_register($wp) {
        $opt = Final_Gear_Auto_Customizer::OPT;

        $add = function ($key, $args, $control, $section = 'fg_hero', $control_class = null) use ($wp, $opt) {
            $sid = $opt . '[' . $key . ']';
            $wp->add_setting($sid, array_merge([
                'type'      => 'option',
                'transport' => 'refresh',
            ], $args));
            $control['settings'] = $sid;
            $control['section']  = $section;
            if ($control_class) {
                $wp->add_control(new $control_class($wp, $sid, $control));
            } else {
                $wp->add_control($sid, $control);
            }
        };

        /* ---- Global settings (section created in class-customizer.php) ---- */
        $add('hero_animation', [
            'default'           => 'kenburns',
            'sanitize_callback' => [$this, 'sanitize_animation'],
        ], [
            'label'    => __('Animation style', 'final-gear-auto-bd'),
            'type'     => 'select',
            'choices'  => self::animations(),
            'priority' => 1,
        ]);

        $add('hero_height', [
            'default' => 520, 'sanitize_callback' => 'absint',
        ], [
            'label' => __('Height (px)', 'final-gear-auto-bd'), 'type' => 'number',
            'input_attrs' => ['min' => 240, 'max' => 900, 'step' => 10], 'priority' => 2,
        ]);

        $add('hero_autoplay', [
            'default' => '1', 'sanitize_callback' => [$this, 'sanitize_bool'],
        ], ['label' => __('Autoplay', 'final-gear-auto-bd'), 'type' => 'checkbox', 'priority' => 3]);

        $add('hero_autoplay_speed', [
            'default' => 5000, 'sanitize_callback' => 'absint',
        ], [
            'label' => __('Autoplay interval (ms)', 'final-gear-auto-bd'), 'type' => 'number',
            'input_attrs' => ['min' => 1500, 'max' => 15000, 'step' => 250], 'priority' => 4,
        ]);

        $add('hero_transition_speed', [
            'default' => 700, 'sanitize_callback' => 'absint',
        ], [
            'label' => __('Transition speed (ms)', 'final-gear-auto-bd'), 'type' => 'number',
            'input_attrs' => ['min' => 200, 'max' => 2000, 'step' => 50], 'priority' => 5,
        ]);

        $add('hero_overlay_strength', [
            'default' => 45, 'sanitize_callback' => 'absint',
        ], [
            'label' => __('Overlay strength (%)', 'final-gear-auto-bd'), 'type' => 'number',
            'input_attrs' => ['min' => 0, 'max' => 90, 'step' => 5], 'priority' => 6,
        ]);

        $add('hero_show_arrows', [
            'default' => '1', 'sanitize_callback' => [$this, 'sanitize_bool'],
        ], ['label' => __('Show arrows', 'final-gear-auto-bd'), 'type' => 'checkbox', 'priority' => 7]);

        $add('hero_show_dots', [
            'default' => '1', 'sanitize_callback' => [$this, 'sanitize_bool'],
        ], ['label' => __('Show dots', 'final-gear-auto-bd'), 'type' => 'checkbox', 'priority' => 8]);

        /* ---- Per-slide sections ---- */
        for ($i = 1; $i <= self::MAX_SLIDES; $i++) {
            $section = 'fg_hero_slide_' . $i;
            $wp->add_section($section, [
                'title'    => sprintf(__('Hero · Slide %d', 'final-gear-auto-bd'), $i),
                'panel'    => 'fg_auto',
                'priority' => 20 + $i,
            ]);

            $add("hero_slide{$i}_image", [
                'default' => '', 'sanitize_callback' => 'absint',
            ], [
                'label'       => __('Image', 'final-gear-auto-bd'),
                'description' => __('Used as the slide background, or as the poster for a video.', 'final-gear-auto-bd'),
                'mime_type'   => 'image',
                'priority'    => 1,
            ], $section, 'WP_Customize_Media_Control');

            $add("hero_slide{$i}_video", [
                'default' => '', 'sanitize_callback' => 'absint',
            ], [
                'label'       => __('Background video (upload)', 'final-gear-auto-bd'),
                'description' => __('Optional. Overrides the image. Muted + looped.', 'final-gear-auto-bd'),
                'mime_type'   => 'video',
                'priority'    => 2,
            ], $section, 'WP_Customize_Media_Control');

            $add("hero_slide{$i}_video_url", [
                'default' => '', 'sanitize_callback' => [$this, 'sanitize_video_url'],
            ], [
                'label'       => __('Or video URL / YouTube / Vimeo', 'final-gear-auto-bd'),
                'description' => __('Direct .mp4/.webm link, a YouTube/Vimeo URL, or a pasted embed code.', 'final-gear-auto-bd'),
                'type'        => 'text',
                'priority'    => 3,
            ], $section);

            $add("hero_slide{$i}_bg", [
                'default' => '#0b1220', 'sanitize_callback' => 'sanitize_hex_color',
            ], [
                'label'    => __('Background color', 'final-gear-auto-bd'),
                'priority' => 4,
            ], $section, 'WP_Customize_Color_Control');

            $add("hero_slide{$i}_title", [
                'default' => '', 'sanitize_callback' => 'sanitize_text_field',
            ], ['label' => __('Title', 'final-gear-auto-bd'), 'type' => 'text', 'priority' => 5], $section);

            $add("hero_slide{$i}_subtitle", [
                'default' => '', 'sanitize_callback' => 'sanitize_text_field',
            ], ['label' => __('Subtitle', 'final-gear-auto-bd'), 'type' => 'text', 'priority' => 6], $section);

            $add("hero_slide{$i}_btn_text", [
                'default' => '', 'sanitize_callback' => 'sanitize_text_field',
            ], ['label' => __('Button text (empty to hide)', 'final-gear-auto-bd'), 'type' => 'text', 'priority' => 7], $section);

            $add("hero_slide{$i}_btn_url", [
                'default' => '', 'sanitize_callback' => 'esc_url_raw',
            ], ['label' => __('Button link', 'final-gear-auto-bd'), 'type' => 'url', 'priority' => 8], $section);
        }
    }

    public function sanitize_animation($value) {
        return array_key_exists($value, self::animations()) ? $value : 'kenburns';
    }

    public function sanitize_bool($value) {
        return $value ? '1' : '0';
    }

    /**
     * Accept a direct URL, a YouTube/Vimeo URL, or a pasted <iframe> embed code.
     * If embed code is pasted, the src URL is extracted and stored.
     */
    public function sanitize_video_url($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (stripos($value, '<iframe') !== false && preg_match('~src=["\']([^"\']+)["\']~i', $value, $m)) {
            $value = $m[1];
        }
        // Allow scheme-relative URLs from embed codes.
        if (strpos($value, '//') === 0) {
            $value = 'https:' . $value;
        }
        return esc_url_raw($value);
    }

    /**
     * Identify the provider of a video URL.
     * Returns ['type' => 'youtube'|'vimeo'|'file', 'embed' => string].
     */
    private function parse_video($url) {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            $id = $m[1];
            $embed = 'https://www.youtube.com/embed/' . $id
                . '?autoplay=1&mute=1&loop=1&playlist=' . $id
                . '&controls=0&rel=0&modestbranding=1&playsinline=1&disablekb=1&fs=0&iv_load_policy=3';
            return ['type' => 'youtube', 'embed' => $embed];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $m)) {
            $embed = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&muted=1&loop=1&background=1';
            return ['type' => 'vimeo', 'embed' => $embed];
        }
        return ['type' => 'file', 'embed' => ''];
    }

    /** Best-effort MIME type for a direct video URL. */
    private function video_type_from_url($url) {
        $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $map = [
            'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/mp4',
            'webm' => 'video/webm', 'ogg' => 'video/ogg', 'ogv' => 'video/ogg',
        ];
        return isset($map[$ext]) ? $map[$ext] : 'video/mp4';
    }

    /* ------------------------------------------------------------------ */
    /* Shortcode render                                                    */
    /* ------------------------------------------------------------------ */

    /** Collect configured slides (those with an image OR a title). */
    private function get_slides() {
        $slides = [];
        for ($i = 1; $i <= self::MAX_SLIDES; $i++) {
            $image     = absint(Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_image", ''));
            $video     = absint(Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_video", ''));
            $video_url = Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_video_url", '');
            $title     = Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_title", '');

            if (!$image && !$video && $video_url === '' && $title === '') {
                continue; // skip empty slot
            }

            $slides[] = [
                'image'     => $image,
                'video'     => $video,
                'video_url' => $video_url,
                'bg'        => Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_bg", '#0b1220'),
                'title'     => $title,
                'subtitle'  => Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_subtitle", ''),
                'btn_text'  => Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_btn_text", ''),
                'btn_url'   => Final_Gear_Auto_Customizer::get_raw("hero_slide{$i}_btn_url", ''),
            ];
        }
        return $slides;
    }

    public function render($atts) {
        $atts = shortcode_atts([
            'animation' => fg_opt('hero_animation', 'kenburns'),
            'height'    => fg_opt('hero_height', 520),
        ], $atts, 'final_gear_hero');

        $slides = $this->get_slides();
        if (empty($slides)) {
            // Helpful hint for admins while configuring; nothing for visitors.
            if (current_user_can('customize')) {
                return '<div class="fg-hero-empty">' . esc_html__('Hero slider: add slides in Customize → Final Gear Auto → Hero · Slide 1.', 'final-gear-auto-bd') . '</div>';
            }
            return '';
        }

        wp_enqueue_style('fg-hero');
        wp_enqueue_script('fg-hero');

        $animation  = $this->sanitize_animation($atts['animation']);
        $height     = absint($atts['height']) ?: 520;
        $autoplay   = fg_opt('hero_autoplay', '1') === '1';
        $speed      = absint(fg_opt('hero_autoplay_speed', 5000)) ?: 5000;
        $transition = absint(fg_opt('hero_transition_speed', 700)) ?: 700;
        $overlay    = absint(fg_opt('hero_overlay_strength', 45));
        $show_arrows = fg_opt('hero_show_arrows', '1') === '1';
        $show_dots   = fg_opt('hero_show_dots', '1') === '1';

        $style = sprintf('--fg-hero-h:%dpx;--fg-hero-t:%dms;--fg-hero-ov:%d%%;', $height, $transition, $overlay);
        $total = count($slides);

        ob_start();
        ?>
        <div class="fg-hero fg-hero--<?php echo esc_attr($animation); ?>"
             style="<?php echo esc_attr($style); ?>"
             data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
             data-speed="<?php echo esc_attr($speed); ?>">
            <div class="fg-hero__viewport">
                <?php foreach ($slides as $n => $slide) :
                    $first = ($n === 0);

                    // Resolve the optional background media. Priority: uploaded
                    // video (file) > video URL (file / YouTube / Vimeo) > image.
                    $file_url = '';
                    $file_type = 'video/mp4';
                    $embed = '';
                    if ($slide['video']) {
                        $file_url  = wp_get_attachment_url($slide['video']);
                        $mime      = get_post_mime_type($slide['video']);
                        $file_type = $mime ? $mime : 'video/mp4';
                    } elseif ($slide['video_url'] !== '') {
                        $parsed = $this->parse_video($slide['video_url']);
                        if ($parsed['type'] === 'file') {
                            $file_url  = $slide['video_url'];
                            $file_type = $this->video_type_from_url($file_url);
                        } else {
                            $embed = $parsed['embed'];
                        }
                    }

                    $poster   = $slide['image'] ? wp_get_attachment_image_url($slide['image'], 'large') : '';
                    $has_media = ($file_url || $embed);

                    $img_html = '';
                    if (!$has_media && $slide['image']) {
                        $img_html = wp_get_attachment_image($slide['image'], 'large', false, [
                            'class'         => 'fg-hero__img',
                            'loading'       => $first ? 'eager' : 'lazy',
                            'decoding'      => 'async',
                            'fetchpriority' => $first ? 'high' : 'auto',
                        ]);
                    }
                    ?>
                    <div class="fg-hero__slide<?php echo $first ? ' is-active' : ''; ?>"
                         style="background-color:<?php echo esc_attr($slide['bg']); ?>;"
                         aria-hidden="<?php echo $first ? 'false' : 'true'; ?>">
                        <?php if ($embed) : ?>
                            <div class="fg-hero__media">
                                <?php if ($poster) : ?>
                                    <img class="fg-hero__img" src="<?php echo esc_url($poster); ?>" alt="" loading="<?php echo $first ? 'eager' : 'lazy'; ?>" decoding="async">
                                <?php endif; ?>
                                <div class="fg-hero__embed">
                                    <iframe data-src="<?php echo esc_url($embed); ?>"<?php echo $first ? ' src="' . esc_url($embed) . '"' : ''; ?>
                                            title="<?php echo esc_attr($slide['title'] ?: 'Background video'); ?>"
                                            frameborder="0" loading="lazy"
                                            allow="autoplay; encrypted-media; picture-in-picture"></iframe>
                                </div>
                            </div>
                        <?php elseif ($file_url) : ?>
                            <div class="fg-hero__media">
                                <video class="fg-hero__video" muted loop playsinline
                                       preload="<?php echo $first ? 'auto' : 'none'; ?>"
                                       <?php if ($poster) : ?>poster="<?php echo esc_url($poster); ?>"<?php endif; ?>>
                                    <source src="<?php echo esc_url($file_url); ?>" type="<?php echo esc_attr($file_type); ?>">
                                </video>
                            </div>
                        <?php elseif ($img_html) : ?>
                            <div class="fg-hero__media"><?php echo $img_html; ?></div>
                        <?php endif; ?>
                        <div class="fg-hero__overlay"></div>
                        <div class="fg-hero__content">
                            <?php if ($slide['title'] !== '') : ?>
                                <h2 class="fg-hero__title"><?php echo esc_html($slide['title']); ?></h2>
                            <?php endif; ?>
                            <?php if ($slide['subtitle'] !== '') : ?>
                                <p class="fg-hero__subtitle"><?php echo esc_html($slide['subtitle']); ?></p>
                            <?php endif; ?>
                            <?php if ($slide['btn_text'] !== '') : ?>
                                <a class="fg-hero__btn" href="<?php echo esc_url($slide['btn_url'] ?: '#'); ?>"><?php echo esc_html($slide['btn_text']); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($show_arrows && $total > 1) : ?>
                <button class="fg-hero__arrow fg-hero__arrow--prev" aria-label="Previous">&#8249;</button>
                <button class="fg-hero__arrow fg-hero__arrow--next" aria-label="Next">&#8250;</button>
            <?php endif; ?>

            <?php if ($show_dots && $total > 1) : ?>
                <div class="fg-hero__dots">
                    <?php for ($d = 0; $d < $total; $d++) : ?>
                        <button class="fg-hero__dot<?php echo $d === 0 ? ' is-active' : ''; ?>" aria-label="Go to slide <?php echo $d + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
