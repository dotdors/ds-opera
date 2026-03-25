<?php
/**
 * Template Part: Video Grid (Landscape)
 * Used for video archives and most video categories
 * Shows landscape video thumbnails with hover overlay
 */

// Don't load directly
if (!defined('ABSPATH')) exit;
?>
<!-- Landscape Video Grid -->
<div class="ovp-production-videos-section">
    <div class="ovp-container">
        <?php if (have_posts()): ?>
            <div class="ovp-production-videos-grid">
                <?php
                $access_control = new OVP_Access_Control();
                
                while (have_posts()): the_post();
                    $video_id = get_the_ID();
                    $has_access = $access_control->user_has_access($video_id);
                    $access_level = get_post_meta($video_id, '_ovp_access_level', true) ?: 'free';
                    $thumbnail = get_post_meta($video_id, '_ovp_video_thumbnail', true);
                    $duration = get_post_meta($video_id, '_ovp_video_duration', true);
                    $categories = get_the_terms($video_id, 'video_category');
                    $production_id = get_post_meta($video_id, '_ovp_production_id', true);
                    ?>
                    
                    <article class="ovp-video-card <?php echo $has_access ? 'accessible' : 'restricted'; ?>">
                        <a href="<?php the_permalink(); ?>" class="ovp-video-link">
                            
                            <!-- Video Thumbnail -->
                            <div class="ovp-video-thumbnail">
                                <?php if ($thumbnail): ?>
                                    <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title_attribute(); ?>">
                                <?php else: ?>
                                    <div class="ovp-no-thumb">
                                        <span class="ovp-video-icon">&#127917;</span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Duration Badge -->
                                <?php if ($duration): ?>
                                    <div class="ovp-duration-overlay">
                                        <?php echo gmdate('G:i:s', $duration); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Lock Overlay (only if needed - PUBLIC never shows lock) -->
                                <?php if (ovp_should_show_lock($access_level, $has_access)): 
                                    $lock_class = ovp_get_lock_class($access_level);
                                ?>
                                    <div class="ovp-lock-overlay <?php echo esc_attr($lock_class); ?>">
                                        <span class="ovp-lock-badge">&#128274;</span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Hover Details -->
                                <div class="ovp-hover-details">
                                    <div class="ovp-hover-info">
                                        <h3><?php the_title(); ?></h3>
                                        
                                        <?php if (has_excerpt()): ?>
                                            <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 15)); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($categories && !is_wp_error($categories)): ?>
                                            <div class="ovp-hover-categories">
                                                <?php foreach ($categories as $category): ?>
                                                    <span class="ovp-category-tag"><?php echo esc_html($category->name); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($production_id): 
                                            $production = get_post($production_id);
                                            if ($production):
                                        ?>
                                            <p class="ovp-production-info">
                                                <?php 
                                                $production_label = OVP_Settings::get_option('production_label_singular', 'Production');
                                                echo esc_html($production_label); ?>: 
                                                <?php echo esc_html($production->post_title); ?>
                                            </p>
                                        <?php endif; endif; ?>
                                        
                                        <div class="ovp-hover-access">
                                            <?php if ($has_access): ?>
                                                <span class="ovp-watch-btn">&#9654; Watch</span>
                                            <?php else: ?>
                                                <span class="ovp-restricted-btn">&#128274; <?php echo ovp_get_access_label_short($access_level); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                        </a>
                    </article>
                    
                <?php endwhile; ?>
            </div>
            
            <!-- Pagination -->
            <?php if (get_the_posts_pagination()): ?>
            <section class="ovp-pagination">
                <div class="ovp-container">
                    <?php
                    the_posts_pagination([
                        'mid_size' => 2,
                        'prev_text' => '&laquo; Previous',
                        'next_text' => 'Next &raquo;',
                        'before_page_number' => '<span class="screen-reader-text">Page </span>',
                    ]);
                    ?>
                </div>
            </section>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="ovp-no-videos">
                <p>No videos found.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
