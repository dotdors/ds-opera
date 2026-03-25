<?php
/**
 * Main template file - Card Grid Layout
 * Displays posts/archives in production-style card grid
 * Location: ds-theme-customizations/templates/index.php (or child theme)
 */

get_header(); ?>

<div class="ovp-archive-page">
    
    <?php if (have_posts()) : ?>
        
        <!-- Page Header -->
        <section class="ovp-archive-header">
            <div class="ovp-container">
                <?php if (is_home() && !is_front_page()) : ?>
                    <h1 class="ovp-archive-title"><?php single_post_title(); ?></h1>
                <?php elseif (is_archive()) : ?>
                    <h1 class="ovp-archive-title"><?php the_archive_title(); ?></h1>
                    <?php if (get_the_archive_description()) : ?>
                        <div class="ovp-archive-description">
                            <?php the_archive_description(); ?>
                        </div>
                    <?php endif; ?>
                <?php elseif (is_search()) : ?>
                    <h1 class="ovp-archive-title">
                        <?php printf(__('Search Results for: %s', 'dandysite-portfolio'), '<span>' . get_search_query() . '</span>'); ?>
                    </h1>
                <?php else : ?>
                    <h1 class="ovp-archive-title"><?php _e('Latest Posts', 'dandysite-portfolio'); ?></h1>
                <?php endif; ?>
            </div>
        </section>

        <!-- Posts Grid -->
        <section class="ovp-posts-section">
            <div class="ovp-container">
                <div class="ovp-production-videos-grid">
                    
                    <?php while (have_posts()) : the_post(); 
    $post_id = get_the_ID();
    $post_type = get_post_type();
    
    // Get thumbnail with priority: video thumbnail > featured image > placeholder
    $thumbnail = '';
    if ($post_type === 'video') {
        // For videos, try video thumbnail first
        $thumbnail = get_post_meta($post_id, '_ovp_video_thumbnail', true);
    }
    if (empty($thumbnail)) {
        // Fallback to featured image
        $thumbnail = get_the_post_thumbnail_url($post_id, 'large');
    }
    
    $categories = get_the_category();
    $post_date = get_the_date();
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('ovp-video-card accessible'); ?>>
    <a href="<?php the_permalink(); ?>" class="ovp-video-link">
        
        <!-- Post Thumbnail -->
        <div class="ovp-video-thumbnail">
            <?php if ($thumbnail): ?>
                <img src="<?php echo esc_url($thumbnail); ?>" 
                     alt="<?php echo esc_attr(get_the_title()); ?>">
            <?php else: ?>
                <div class="ovp-no-thumb">
                    <span class="ovp-video-icon">🎭</span>
                </div>
            <?php endif; ?>
            

            
            <!-- Hover Details -->
            <div class="ovp-hover-details">
                <div class="ovp-hover-info">
                    <?php if (has_excerpt()): ?>
                        <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 20)); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($categories && !is_wp_error($categories)): ?>
                        <div class="ovp-hover-categories">
                            <?php foreach ($categories as $category): ?>
                                <span class="ovp-category-tag"><?php echo esc_html($category->name); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Visible Card Info -->
        <div class="ovp-video-info">
            <h3><?php the_title(); ?></h3>
            <?php if (has_excerpt()): ?>
                <p class="ovp-video-excerpt"><?php echo esc_html(wp_trim_words(get_the_excerpt(), 15)); ?></p>
            <?php endif; ?>
        </div>
        
    </a>
</article>

<?php endwhile; ?>
                    
                </div>
            </div>
        </section>

        <!-- Pagination -->
        <section class="ovp-pagination">
            <div class="ovp-container">
                <?php
                the_posts_pagination([
                    'mid_size' => 2,
                    'prev_text' => __('&laquo; Previous', 'dandysite-portfolio'),
                    'next_text' => __('Next &raquo;', 'dandysite-portfolio'),
                    'class' => 'ovp-pagination-links'
                ]);
                ?>
            </div>
        </section>

    <?php else : ?>
        
        <!-- No Posts Found -->
        <section class="ovp-no-posts">
            <div class="ovp-container">
                <div class="ovp-no-posts-content">
                    <span class="ovp-no-posts-icon">🔍</span>
                    <h1><?php _e('Nothing Found', 'dandysite-portfolio'); ?></h1>
                    
                    <?php if (is_search()) : ?>
                        <p><?php _e('Sorry, no results match your search. Try different keywords.', 'dandysite-portfolio'); ?></p>
                        <?php get_search_form(); ?>
                    <?php else : ?>
                        <p><?php _e('Check back soon for updates.', 'dandysite-portfolio'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        
    <?php endif; ?>
    
</div>

<?php get_footer(); ?>