<?php
/**
 * Template part for displaying video search results
 * Place in: /wp-content/themes/dandysite-jane/template-parts/content-search-video.php
 * Uses existing .ovp-card classes from _archives.less + video-specific meta
 * 
 * @package DandysiteJane
 */

$access_level = get_post_meta(get_the_ID(), '_video_access_level', true);
$vimeo_url = get_post_meta(get_the_ID(), '_video_url', true);
$duration = get_post_meta(get_the_ID(), '_video_duration', true);
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('ovp-card ovp-video-card'); ?>>
    
    <div class="ovp-card-image">
        <a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('large', ['loading' => 'lazy']); ?>
            <?php else : ?>
                <img src="<?php echo esc_url(OVP_PLUGIN_URL . 'assets/images/placeholder-video.jpg'); ?>" 
                     alt="<?php the_title_attribute(); ?>" 
                     loading="lazy">
            <?php endif; ?>
            
            <?php if ($duration) : ?>
                <span class="ovp-video-duration"><?php echo esc_html($duration); ?></span>
            <?php endif; ?>
            
            <?php if ($access_level && $access_level !== 'free') : ?>
                <span class="ovp-lock-icon <?php echo $access_level === 'paid' ? 'gold' : ''; ?>">
                    🔒
                </span>
            <?php endif; ?>
        </a>
    </div>
    
    <div class="ovp-card-content">
        
        <div class="ovp-card-meta">
            <span class="ovp-post-type">Video</span>
            
            <?php
            // Get associated production
            $production_id = get_post_meta(get_the_ID(), '_production_id', true);
            if ($production_id) :
                $production = get_post($production_id);
                if ($production) :
            ?>
                <span class="ovp-production-link">
                    <a href="<?php echo get_permalink($production_id); ?>">
                        <?php echo esc_html($production->post_title); ?>
                    </a>
                </span>
            <?php 
                endif;
            endif; 
            ?>
        </div>
        
        <h2 class="ovp-card-title">
            <a href="<?php the_permalink(); ?>">
                <?php the_title(); ?>
            </a>
        </h2>
        
        <?php if (has_excerpt()) : ?>
            <div class="ovp-card-excerpt">
                <?php the_excerpt(); ?>
            </div>
        <?php endif; ?>
        
        <div class="ovp-card-footer">
            <?php if ($access_level === 'free' || OVP_Access::user_can_view(get_the_ID())) : ?>
                <a href="<?php the_permalink(); ?>" class="ovp-card-link ovp-watch-btn">
                    <?php esc_html_e('Watch Now', 'opera-video-plugin'); ?> ▶
                </a>
            <?php else : ?>
                <a href="<?php the_permalink(); ?>" class="ovp-card-link">
                    <?php esc_html_e('View Details', 'opera-video-plugin'); ?> →
                </a>
            <?php endif; ?>
        </div>
        
    </div>
    
</article>
