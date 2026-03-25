<?php
/**
 * Template for displaying Production archive
 * Updated with PUBLIC access level support
 */

get_header(); ?>

<div class="ovp-livestream-archive">
    <div class="ovp-container">
        
        <!-- Page Header -->
        <header class="ovp-archive-header">
            <h1 class="ovp-archive-title"><?php echo esc_html(strtoupper(OVP_Settings::get_option('production_label_plural', 'PRODUCTIONS'))); ?></h1>
            <?php if (get_the_archive_description()): ?>
                <div class="ovp-archive-description">
                    <?php the_archive_description(); ?>
                </div>
            <?php endif; ?>
        </header>

        <!-- Production Grid -->
        <?php include(plugin_dir_path(__FILE__) . 'parts/poster-grid.php'); ?>
        
        <!-- Pagination -->
        <?php if (get_the_posts_pagination()): ?>
            <div class="ovp-pagination">
                <?php echo get_the_posts_pagination([
                    'prev_text' => '&larr; Previous',
                    'next_text' => 'Next &larr;’',
                    'before_page_number' => '<span class="meta-nav screen-reader-text">Page </span>',
                ]); ?>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php get_footer(); ?>
