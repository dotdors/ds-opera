<?php
/**
 * Template: Production Type Archive
 * Shows productions filtered by type (Film, Series, Documentary, etc.)
 * Uses portrait poster grid format
 */

get_header();
$term = get_queried_object();
?>

<div class="ovp-livestream-archive">
    <div class="ovp-container">
        
        <!-- Page Header -->
        <header class="ovp-archive-header">
            <h1 class="ovp-archive-title"><?php echo esc_html(strtoupper($term->name)); ?> <?php echo esc_html(strtoupper(OVP_Settings::get_option('production_label_plural', 'Productions'))); ?></h1>
            <?php if ($term && !empty($term->description)): ?>
                <div class="ovp-archive-description">
                    <?php echo wpautop($term->description); ?>
                </div>
            <?php endif; ?>
        </header>

        <!-- Poster Grid -->
       <?php include(plugin_dir_path(__FILE__) . 'parts/poster-grid.php'); ?>
        
    </div>
</div>

<?php get_footer(); ?>
