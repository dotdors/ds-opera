<?php
/**
 * Template: Video Archive
 * Shows all videos in landscape grid format
 */

get_header();
?>

<div class="ovp-single-video-page">
    <!-- Title Section -->
    <div class="ovp-title-section">
        <div class="ovp-container">
            <h1 class="ovp-video-title">All Videos</h1>
        </div>
    </div>

    <!-- Video Grid -->
  <?php include(plugin_dir_path(__FILE__) . 'parts/video-grid.php'); ?>
</div>

<?php get_footer(); ?>
