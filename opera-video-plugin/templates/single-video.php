<?php
/**
 * Template for displaying single video posts
 * Updated with PUBLIC access level support
 */

get_header();

// Get video metadata
$vimeo_url = get_post_meta(get_the_ID(), '_ovp_vimeo_url', true);
$vimeo_id = get_post_meta(get_the_ID(), '_ovp_vimeo_id', true);
$oembed_html = get_post_meta(get_the_ID(), '_ovp_oembed_html', true);
$thumbnail = get_post_meta(get_the_ID(), '_ovp_video_thumbnail', true);
$duration = get_post_meta(get_the_ID(), '_ovp_video_duration', true);
$access_level = get_post_meta(get_the_ID(), '_ovp_access_level', true) ?: 'free';
$production_id = get_post_meta(get_the_ID(), '_ovp_production_id', true);
$categories = get_the_terms(get_the_ID(), 'video_category');

// Check access
$access_control = new OVP_Access_Control();
$has_access = $access_control->user_has_access(get_the_ID());
?>

<main id="primary" class="site-main ovp-single-video-page">
    
    <!-- Full-Width Video Section -->
    <section class="ovp-video-section">
        <?php if ($has_access): ?>
            <!-- User Has Access: Show Video -->
            <div class="ovp-video-player-full">
                <?php if ($oembed_html): ?>
                    <?php echo $oembed_html; ?>
                <?php elseif ($vimeo_id): ?>
                    <iframe src="https://player.vimeo.com/video/<?php echo esc_attr($vimeo_id); ?>" 
                            width="100%" 
                            height="100%" 
                            frameborder="0" 
                            allow="autoplay; fullscreen; picture-in-picture" 
                            allowfullscreen>
                    </iframe>
                <?php else: ?>
                    <div class="ovp-no-video">
                        <p>Video not available</p>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php else: ?>
            <!-- User Needs Access: Show Restricted Content -->
            <div class="ovp-access-required-full">
            <?php if ($thumbnail): ?>
                <div class="ovp-restricted-placeholder">
                    <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php the_title(); ?>" class="ovp-restricted-bg">
                    <div class="ovp-restricted-overlay">
                        <?php echo do_shortcode('[ovp_login_form context="restricted" access_level="' . $access_level . '"]'); ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="ovp-access-required-no-thumb">
                    <?php echo do_shortcode('[ovp_login_form context="restricted" access_level="' . $access_level . '"]'); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Content Section Below Video -->
    <div class="ovp-container">
        <div class="ovp-content-wrapper">
            
            <!-- Title and Production Link -->
            <div class="ovp-video-header-below">
                <?php if ($production_id): ?>
                    <div class="ovp-production-breadcrumb">
                        <a href="<?php echo get_permalink($production_id); ?>" class="ovp-production-link">
                            &larr; <?php echo get_the_title($production_id); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <h1 class="ovp-video-title-below"><?php the_title(); ?></h1>
            </div>

            <!-- Video Metadata -->
            <div class="ovp-video-meta-below">
                <div class="ovp-meta-items">
                    <?php if ($categories && !is_wp_error($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <div class="ovp-meta-item">
                                <a href="<?php echo esc_url(get_term_link($category)); ?>" class="xovp-category-badge xovp-category-<?php echo esc_attr(strtolower($category->slug)); ?>">
                                    <?php echo esc_html($category->name); ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <?php if ($duration): ?>
                        <div class="ovp-meta-item">
                            <span class="ovp-meta-label">Duration:</span>
                            <span class="ovp-meta-value"><?php echo gmdate('H:i:s', $duration); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="ovp-meta-item">
                        <span class="ovp-meta-label">Access:</span>
                        <span class="ovp-access-badge ovp-access-<?php echo esc_attr($access_level); ?>">
                            <?php echo ovp_get_access_label($access_level); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Video Description/Content -->
            <?php if (get_the_content()): ?>
                <div class="ovp-description-below">
                    <?php 
                    // Get raw content and strip embeds/shortcodes
                    $content = get_the_content();
                    $content = strip_shortcodes($content);
                    
                    // Remove WordPress auto-embeds
                    global $wp_embed;
                    if (isset($wp_embed)) {
                        remove_filter('the_content', array($wp_embed, 'autoembed'), 8);
                    }
                    
                    // Apply basic formatting but not embeds
                    $content = wpautop($content);
                    $content = str_replace(']]>', ']]&gt;', $content);
                    
                    // Count words in content
                    $word_count = str_word_count(strip_tags($content));
                    
                    if ($word_count > 75) {
                        $excerpt = wp_trim_words($content, 75, '...');
                        echo '<div class="ovp-description-excerpt">';
                        echo $excerpt;
                        echo '</div>';
                        echo '<div class="ovp-description-full" style="display:none;">';
                        echo $content;
                        echo '</div>';
                        echo '<button class="ovp-read-more-btn" onclick="this.previousElementSibling.style.display=\'block\'; this.previousElementSibling.previousElementSibling.style.display=\'none\'; this.style.display=\'none\';">Read More</button>';
                    } else {
                        echo $content;
                    }
                    ?>
                </div>
            <?php endif; ?>

            <!-- Production Sponsor if applicable -->
            <?php if ($production_id): 
                $sponsor_name = get_post_meta($production_id, '_ovp_production_sponsor_name', true);
                $sponsor_link = get_post_meta($production_id, '_ovp_production_sponsor_link', true);
                $sponsor_logo_id = get_post_meta($production_id, '_ovp_production_sponsor_logo_id', true);
                $sponsor_logo = $sponsor_logo_id ? wp_get_attachment_image_url($sponsor_logo_id, 'medium') : '';
                
                if ($sponsor_name || $sponsor_logo):
            ?>
                <div class="ovp-sponsor-section">
                    <h4>Sponsored by</h4>
                    <?php if ($sponsor_logo): ?>
                        <?php if ($sponsor_link): ?>
                            <a href="<?php echo esc_url($sponsor_link); ?>" target="_blank" rel="noopener noreferrer">
                                <img src="<?php echo esc_url($sponsor_logo); ?>" alt="<?php echo esc_attr($sponsor_name); ?>" class="ovp-sponsor-logo">
                            </a>
                        <?php else: ?>
                            <img src="<?php echo esc_url($sponsor_logo); ?>" alt="<?php echo esc_attr($sponsor_name); ?>" class="ovp-sponsor-logo">
                        <?php endif; ?>
                    <?php elseif ($sponsor_name): ?>
                        <?php if ($sponsor_link): ?>
                            <a href="<?php echo esc_url($sponsor_link); ?>" target="_blank" rel="noopener noreferrer" class="ovp-sponsor-text">
                                <?php echo esc_html($sponsor_name); ?>
                            </a>
                        <?php else: ?>
                            <span class="ovp-sponsor-text"><?php echo esc_html($sponsor_name); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; endif; ?>

        </div>
    </div>

    <!-- Related Videos Section -->
    <?php
    if ($production_id) {
        $related_videos = get_posts([
            'post_type' => 'video',
            'meta_key' => '_ovp_production_id',
            'meta_value' => $production_id,
            'post__not_in' => [get_the_ID()],
            'numberposts' => 6,
            'post_status' => 'publish'
        ]);

        if ($related_videos):
    ?>
        <section class="ovp-related-section">
            <div class="ovp-container">
                <h3>More from <?php echo get_the_title($production_id); ?></h3>
                <div class="ovp-related-grid">
                    <?php foreach ($related_videos as $related): 
                        $rel_thumbnail = get_post_meta($related->ID, '_ovp_video_thumbnail', true);
                        $rel_duration = get_post_meta($related->ID, '_ovp_video_duration', true);
                        $rel_access = get_post_meta($related->ID, '_ovp_access_level', true) ?: 'free';
                        $rel_has_access = $access_control->user_has_access($related->ID);
                        $rel_categories = get_the_terms($related->ID, 'video_category');
                        $rel_excerpt = get_the_excerpt($related->ID);
                    ?>
                        <div class="ovp-video-card">
                            <a href="<?php echo get_permalink($related->ID); ?>" class="ovp-video-link">
                                <div class="ovp-video-thumbnail">
                                    <?php if ($rel_thumbnail): ?>
                                        <img src="<?php echo esc_url($rel_thumbnail); ?>" alt="<?php echo esc_attr($related->post_title); ?>">
                                    <?php else: ?>
                                        <div class="ovp-no-thumb">
                                            <span class="ovp-video-icon">&#127916;</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    // Only show lock if needed (PUBLIC never shows lock)
                                    if (ovp_should_show_lock($rel_access, $rel_has_access)): 
                                        $lock_class = ovp_get_lock_class($rel_access);
                                    ?>
                                        <div class="ovp-lock-overlay <?php echo esc_attr($lock_class); ?>">
                                            <span class="ovp-lock-badge">&#128274;</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($rel_duration): ?>
                                        <span class="ovp-duration-overlay"><?php echo gmdate('i:s', $rel_duration); ?></span>
                                    <?php endif; ?>
                                    
                                    <!-- Hover Details Overlay -->
                                    <div class="ovp-hover-details">
                                        <div class="ovp-hover-info">
                                            <h3><?php echo esc_html($related->post_title); ?></h3>
                                            
                                            <?php if ($rel_categories && !is_wp_error($rel_categories)): ?>
                                                <div class="ovp-hover-categories">
                                                    <?php foreach ($rel_categories as $cat): ?>
                                                        <span class="ovp-category-tag"><?php echo esc_html($cat->name); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($rel_excerpt): ?>
                                                <p><?php echo esc_html(wp_trim_words($rel_excerpt, 15)); ?></p>
                                            <?php endif; ?>
                                            
                                            <div class="ovp-hover-access">
                                                <?php if ($rel_has_access): ?>
                                                    <span class="ovp-watch-btn">Watch Now</span>
                                                <?php else: ?>
                                                    <span class="ovp-restricted-btn"><?php echo ovp_get_access_label_short($rel_access); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php 
        endif;
    }
    ?>

</main>

<?php get_footer(); ?>
