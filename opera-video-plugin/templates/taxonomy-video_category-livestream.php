<?php
/**
 * Template for displaying Livestream video category archive
 * Updated with PUBLIC access level support
 */

get_header(); ?>

<div class="ovp-livestream-archive">
    <div class="ovp-container">
        
        <!-- Page Header -->
        <header class="ovp-archive-header">
            <h1 class="ovp-archive-title">LIVESTREAMS</h1>
            <?php 
            $term = get_queried_object();
            if ($term && !empty($term->description)): ?>
                <div class="ovp-archive-description">
                    <?php echo wpautop($term->description); ?>
                </div>
            <?php endif; ?>
        </header>

        <!-- Livestream Grid -->
        <?php include(plugin_dir_path(__FILE__) . 'parts/poster-grid.php'); ?>
        
    </div>
</div>

<?php get_footer(); ?>
