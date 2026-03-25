<?php
/**
 * Template for displaying single production posts
 * Updated with hero video access control
 */

get_header(); ?>

<?php while (have_posts()): the_post(); 
    $production_id = get_the_ID();
    $primary_video_id = get_post_meta($production_id, '_ovp_primary_video_id', true);
    
    // Get primary video data and check access
    $video_data = null;
    $primary_video_access = null;
    $user_has_primary_access = false;
    
    if ($primary_video_id) {
        $video = get_post($primary_video_id);
        if ($video) {
            // Check if user can access this primary video
            $primary_video_access = get_post_meta($primary_video_id, '_ovp_access_level', true) ?: 'free';
            $user_has_primary_access = ovp_user_can_access($primary_video_id);
            
            $video_data = [
                'id' => $primary_video_id,
                'title' => $video->post_title,
                'vimeo_url' => get_post_meta($primary_video_id, '_ovp_vimeo_url', true),
                'vimeo_id' => get_post_meta($primary_video_id, '_ovp_vimeo_id', true),
                'oembed_html' => get_post_meta($primary_video_id, '_ovp_oembed_html', true),
                'thumbnail' => get_post_meta($primary_video_id, '_ovp_video_thumbnail', true),
                'duration' => get_post_meta($primary_video_id, '_ovp_video_duration', true),
                'content' => $video->post_content,
                'access_level' => $primary_video_access
            ];
        }
    }
    
    // Get all videos in this production
    $all_videos = get_posts([
        'post_type' => 'video',
        'meta_key' => '_ovp_production_id',
        'meta_value' => $production_id,
        'numberposts' => -1,
        'post_status' => 'publish'
    ]);
?>

<div class="ovp-single-production-page">
    
    <!-- Hero Section - Side by Side -->
    <section class="ovp-production-hero" id="productionHero">
        <div class="ovp-hero-container">
            
            <!-- Left: Production Info -->
            <div class="ovp-hero-info" id="heroInfo">
                <div class="ovp-hero-info-content">
                    <h1 class="ovp-production-title"><?php the_title(); ?></h1>
                    
                    <?php 
                    $description = get_the_content();
                    if (empty($description) && $video_data) {
                        $description = $video_data['content'];
                    }
                    
                    if ($description): 
                        $clean_description = strip_shortcodes($description);
                        $clean_description = preg_replace('/<!-- wp:.*?-->/s', '', $clean_description);
                        $clean_description = preg_replace('/<!-- \/wp:.*?-->/s', '', $clean_description);
                        
                        $formatted = wpautop(trim($clean_description));
                        
                        $all_paragraphs = array_filter(
                            explode('</p>', $formatted),
                            function($p) {
                                return !empty(trim(strip_tags($p)));
                            }
                        );
                        
                        $preview = '';
                        $rest = '';
                        
                        if (!empty($all_paragraphs)) {
                            $preview = reset($all_paragraphs) . '</p>';
                            $rest_array = array_slice($all_paragraphs, 1);
                            $rest = !empty($rest_array) ? implode('</p>', $rest_array) : '';
                        }
                        
                        $has_more = !empty(trim(strip_tags($rest)));
                    ?>
                        <div class="ovp-production-description">
                            <?php if ($preview): ?>
                                <div class="ovp-description-preview">
                                    <?php echo wp_kses_post($preview); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($has_more): ?>
                                <details id="productionDescription">
                                    <summary class="ovp-expand-btn"></summary>
                                    <div class="ovp-description-content">
                                        <?php echo wp_kses_post($rest); ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right: Primary Video with Access Control -->
            <div class="ovp-hero-video" id="heroVideo">
                <?php if ($video_data): ?>
                    <?php if ($user_has_primary_access): ?>
                        <!-- User Has Access: Show Video -->
                        <div class="ovp-production-player">
                            <?php if ($video_data['oembed_html']): ?>
                                <?php echo $video_data['oembed_html']; ?>
                            <?php elseif ($video_data['vimeo_id']): ?>
                                <div style="padding:56.25% 0 0 0;position:relative;">
                                    <iframe src="https://player.vimeo.com/video/<?php echo esc_attr($video_data['vimeo_id']); ?>" 
                                            frameborder="0" 
                                            allow="autoplay; fullscreen; picture-in-picture" 
                                            allowfullscreen 
                                            style="position:absolute;top:0;left:0;width:100%;height:100%;">
                                    </iframe>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- User Needs Access: Show Restricted Content -->
                        <div class="ovp-hero-restricted">
                            <?php if ($video_data['thumbnail']): ?>
                                <div class="ovp-restricted-placeholder">
                                    <img src="<?php echo esc_url($video_data['thumbnail']); ?>" 
                                         alt="<?php echo esc_attr($video_data['title']); ?>" 
                                         class="ovp-restricted-bg">
                                    <div class="ovp-restricted-overlay">
                                        <?php echo do_shortcode('[ovp_login_form context="restricted" access_level="' . $primary_video_access . '"]'); ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="ovp-hero-restricted-no-thumb">
                                    <?php echo do_shortcode('[ovp_login_form context="restricted" access_level="' . $primary_video_access . '"]'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- No Primary Video Selected -->
                    <div class="ovp-no-primary-video">
                        <?php if (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('large'); ?>
                        <?php else: ?>
                            <div class="ovp-placeholder">
                                <span class="ovp-placeholder-icon">&#127917;</span>
                                <p>No primary video selected</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
    </section>
    
    <!-- Videos in Production Section -->
    <?php if ($all_videos): 
        $production_label = OVP_Settings::get_option('production_label_singular', 'Production');
    ?>
    <section class="ovp-production-videos-section">
        <div class="ovp-container">
            <h2 class="ovp-section-title">Videos in this <?php echo esc_html($production_label); ?></h2>
            
            <div class="ovp-production-videos-grid">
                <?php foreach ($all_videos as $video): 
                    $vid_id = $video->ID;
                    $vid_thumbnail = get_post_meta($vid_id, '_ovp_video_thumbnail', true);
                    $vid_duration = get_post_meta($vid_id, '_ovp_video_duration', true);
                    $vid_access = get_post_meta($vid_id, '_ovp_access_level', true) ?: 'free';
                    $vid_categories = get_the_terms($vid_id, 'video_category');
                    $user_has_access = ovp_user_can_access($vid_id);
                    $is_primary = ($vid_id == $primary_video_id);
                ?>
                
                <article class="ovp-video-card <?php echo $user_has_access ? 'accessible' : 'restricted'; ?> <?php echo $is_primary ? 'is-primary' : ''; ?>">
                    <a href="<?php echo get_permalink($vid_id); ?>" class="ovp-video-link">
                        
                        <!-- Video Thumbnail -->
                        <div class="ovp-video-thumbnail">
                            <?php if ($vid_thumbnail): ?>
                                <img src="<?php echo esc_url($vid_thumbnail); ?>" 
                                     alt="<?php echo esc_attr($video->post_title); ?>">
                            <?php else: ?>
                                <div class="ovp-no-thumb">
                                    <span class="ovp-video-icon">&#127917;</span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($is_primary): ?>
                                <div class="ovp-primary-badge">Featured</div>
                            <?php endif; ?>
                            
                            <!-- Duration Badge -->
                            <?php if ($vid_duration): ?>
                                <div class="ovp-duration-overlay">
                                    <?php echo gmdate('G:i:s', $vid_duration); ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Lock Overlay (only if needed - PUBLIC never shows lock) -->
                            <?php if (ovp_should_show_lock($vid_access, $user_has_access)): 
                                $vid_lock_class = ovp_get_lock_class($vid_access);
                            ?>
                                <div class="ovp-lock-overlay <?php echo esc_attr($vid_lock_class); ?>">
                                    <span class="ovp-lock-badge">&#128274;</span>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Hover Details -->
                            <div class="ovp-hover-details">
                                <div class="ovp-hover-info">
                                    <h3><?php echo esc_html($video->post_title); ?></h3>
                                    
                                    <?php if ($video->post_excerpt): ?>
                                        <p><?php echo esc_html(wp_trim_words($video->post_excerpt, 15)); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($vid_categories && !is_wp_error($vid_categories)): ?>
                                        <div class="ovp-hover-categories">
                                            <?php foreach ($vid_categories as $category): ?>
                                                <span class="ovp-category-tag"><?php echo esc_html($category->name); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="ovp-hover-access">
                                        <?php if ($user_has_access): ?>
                                            <span class="ovp-watch-btn">&#9654; Watch</span>
                                        <?php else: ?>
                                            <span class="ovp-restricted-btn">&#128274; <?php echo ovp_get_access_label_short($vid_access); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </a>
                </article>
                
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Production Sponsor Section-->
    <?php
    $sponsor = ovp_get_production_sponsor(get_the_ID());
    if ($sponsor):
    ?>
    <section class="ovp-sponsor-section">
        <div class="ovp-container">
            <h4>Sponsored by</h4>
            <?php if ($sponsor['link']): ?>
                <a href="<?php echo esc_url($sponsor['link']); ?>" 
                   target="_blank" 
                   rel="noopener noreferrer">
                    <img src="<?php echo esc_url($sponsor['logo_url']); ?>" 
                         alt="<?php echo esc_attr($sponsor['name']); ?>" 
                         class="ovp-sponsor-logo">
                </a>
            <?php else: ?>
                <img src="<?php echo esc_url($sponsor['logo_url']); ?>" 
                     alt="<?php echo esc_attr($sponsor['name']); ?>" 
                     class="ovp-sponsor-logo">
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Production scroll snap script loaded');
    
    const description = document.getElementById('productionDescription');
    const hero = document.getElementById('productionHero');
    const heroVideo = document.getElementById('heroVideo');
    
    console.log('Elements found:', {
        description: !!description,
        hero: !!hero,
        heroVideo: !!heroVideo
    });
    
    let hasSnapped = false;
    
    if (description) {
        description.addEventListener('toggle', function() {
            console.log('Details toggled, open:', this.open);
            if (this.open) {
                // Expand layout
                hero.classList.add('expanded');
                hasSnapped = false; // Reset snap flag when expanding
            } else {
                hero.classList.remove('expanded');
                hasSnapped = false;
            }
        });
    }
    
    // Scroll-triggered snap when video becomes visible
    if (heroVideo) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                console.log('Video intersection:', entry.intersectionRatio);
                
                // If video is 50% visible and we haven't snapped yet
                if (entry.isIntersecting && 
                    entry.intersectionRatio >= 0.5 && 
                    !hasSnapped &&
                    hero.classList.contains('expanded')) {
                    
                    console.log('Snapping to video!');
                    hasSnapped = true;
                    heroVideo.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        }, {
            threshold: [0.5] // Trigger when 50% visible
        });
        
        observer.observe(heroVideo);
        console.log('IntersectionObserver attached to heroVideo');
    }
});
</script>

<?php endwhile; ?>

<?php get_footer(); ?>
