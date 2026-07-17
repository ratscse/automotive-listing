<?php get_header(); ?>

<div class="final-gear-archive-wrap">
    <div class="final-gear-archive-container">

        <div class="final-gear-archive-layout">
            <aside class="final-gear-sidebar-column">
                <?php 
                if (class_exists('Final_Gear_Auto_Archive_Filters')) {
                    Final_Gear_Auto_Archive_Filters::render_filter_sidebar();
                } else {
                    echo '<!-- Filter class not found -->';
                }
                ?>
            </aside>

            <main id="final-gear-ajax-results" class="final-gear-content-column">
                <div class="final-gear-archive-grid">
                    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
                        <?php include FINAL_GEAR_AUTO_PATH . 'templates/partials/card-shortcode.php'; ?>
                    <?php endwhile; ?>
                </div>
                <div class="final-gear-pagination">
                    <?php echo paginate_links(['type' => 'list']); ?>
                </div>
                <?php else : ?>
                    <div class="final-gear-no-results"><h4>No vehicles found.</h4></div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</div>


<?php get_footer(); ?>