<?php
/**
 * Template: Video Category Archive
 * Shows all videos in landscape grid format
 */


?>
<?php 
get_header(); 
$term = get_queried_object();
?>
<div class="ovp-single-video-page">
    <div class="ovp-title-section">
        <div class="ovp-container">
            <h1 class="ovp-video-title"><?php echo esc_html($term->name); ?></h1>
            <?php if ($term->description): ?>
                <p class="ovp-category-description"><?php echo esc_html($term->description); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php include(plugin_dir_path(__FILE__) . 'parts/video-grid.php'); ?>
</div>
<?php get_footer(); ?>