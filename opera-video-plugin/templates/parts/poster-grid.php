<?php
/**
 * Template Part: Poster Grid (Portrait)
 * Used for productions and livestream category
 * Shows portrait poster images with title below and elaborate hover
 */

// Don't load directly
if (!defined('ABSPATH')) exit;

// Determine if this is for videos or productions
$post_type = get_post_type();
$is_video = ($post_type === 'video');
$is_production = ($post_type === 'production');
?>

<!-- Poster Grid -->
<div class="ovp-livestream-grid">
    <?php if (have_posts()): ?>
        <?php while (have_posts()): the_post(); 
            $item_id = get_the_ID();
            $access_level = get_post_meta($item_id, '_ovp_access_level', true) ?: 'free';
            
            // Check if user has access
            $has_access = ovp_user_can_access($item_id);
            
            // Get image - priority: featured image > video thumbnail > placeholder
            $image_url = '';
            if (has_post_thumbnail()) {
                $image_url = get_the_post_thumbnail_url($item_id, 'large');
            } elseif ($is_video) {
                $video_thumbnail = get_post_meta($item_id, '_ovp_video_thumbnail', true);
                if ($video_thumbnail) {
                    $image_url = $video_thumbnail;
                }
            } elseif ($is_production) {
                // For productions, check primary video thumbnail
                $primary_video_id = get_post_meta($item_id, '_ovp_primary_video_id', true);
                if ($primary_video_id) {
                    $video_thumbnail = get_post_meta($primary_video_id, '_ovp_video_thumbnail', true);
                    if ($video_thumbnail) {
                        $image_url = $video_thumbnail;
                    }
                }
            }
            
            // Video-specific data (for livestream category)
            $duration = $is_video ? get_post_meta($item_id, '_ovp_video_duration', true) : null;
            $production_id = $is_video ? get_post_meta($item_id, '_ovp_production_id', true) : null;
            $release_date = $is_video ? get_post_meta($item_id, '_ovp_release_date', true) : null;
            
            // Get production info if this is a video
            $production_title = '';
            $production_composer = '';
            if ($production_id) {
                $production = get_post($production_id);
                if ($production) {
                    $production_title = $production->post_title;
                    $production_composer = get_post_meta($production_id, '_ovp_composer', true);
                }
            }
            
            // Determine status for livestreams
            $is_livestream_category = is_tax('video_category', 'livestream');
            $is_live = false; // Could add meta field for this
        ?>
        
        <article class="ovp-livestream-card <?php echo $has_access ? 'accessible' : 'restricted'; ?>">
            <a href="<?php the_permalink(); ?>" class="ovp-card-link">
                
                <!-- Card Image -->
                <div class="ovp-card-image">
                    <?php if ($image_url): ?>
                        <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                    <?php else: ?>
                        <div class="ovp-placeholder-image">
                            <span class="ovp-video-icon">&#127917;</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Status Badges (for livestream videos) -->
                    <?php if ($is_livestream_category && $is_video): ?>
                        <div class="ovp-status-badge">
                            <span class="ovp-livestream-badge">LIVESTREAM</span>
                            <?php if ($is_live): ?>
                                <span class="ovp-air-status">ON AIR</span>
                            <?php elseif ($duration): ?>
                                <span class="ovp-air-status"><?php echo gmdate('G:i:s', $duration); ?></span>
                            <?php else: ?>
                                <span class="ovp-air-status">OFF AIR</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Access Restriction Overlay (only if needed - PUBLIC never shows lock) -->
                    <?php if (ovp_should_show_lock($access_level, $has_access)): 
                        $lock_class = ovp_get_lock_class($access_level);
                    ?>
                        <div class="ovp-access-overlay <?php echo esc_attr($lock_class); ?>">
                            <span class="ovp-lock-icon">&#128274;</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Hover Detail Overlay -->
                    <div class="ovp-hover-overlay">
                        <div class="ovp-hover-content">
                            
                            <?php if ($production_title && $is_video): ?>
                                <div class="ovp-hover-production">
                                    <strong><?php echo esc_html($production_title); ?></strong>
                                    <?php if ($production_composer): ?>
                                        <br><span class="ovp-composer"><?php echo esc_html($production_composer); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($release_date && $is_video): ?>
                                <div class="ovp-hover-release-date">
                                    <strong>Released:</strong> <?php echo date('F j, Y', strtotime($release_date)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (get_the_content()): ?>
                                <div class="ovp-hover-description">
                                    <?php 
                                    $content = get_the_content();
                                    $content = wp_trim_words(strip_tags($content), 30);
                                    echo wpautop($content);
                                    ?>
                                    <div class="ovp-description-fade"></div>
                                </div>
                            <?php elseif (has_excerpt()): ?>
                                <div class="ovp-hover-description">
                                    <?php the_excerpt(); ?>
                                    <div class="ovp-description-fade"></div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Access Status -->
                            <div class="ovp-hover-access">
                                <?php if ($has_access): ?>
                                    <span class="ovp-access-granted">
                                        <?php echo $is_production ? '&#9654; View Production' : '&#9654; Watch Now'; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="ovp-access-required">&#128274; <?php echo ovp_get_access_label_short($access_level); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Card Title (Always Visible) -->
                <div class="ovp-card-title">
                    <h2><?php the_title(); ?></h2>
                </div>
                
            </a>
        </article>
        
        <?php endwhile; ?>
        
    <?php else: ?>
        <div class="ovp-no-videos">
            <p>No <?php echo $is_production ? 'productions' : 'videos'; ?> found.</p>
        </div>
    <?php endif; ?>
</div>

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
