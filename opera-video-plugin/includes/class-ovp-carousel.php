<?php
/**
 * Opera Video Plugin - Carousel Shortcodes
 * Handles [ovp_carousel] shortcode for Browse page carousels
 * 
 * Usage:
 * [ovp_carousel style="hero" category="featured" limit="5"]
 * [ovp_carousel style="landscape" category="whatsnew" limit="6"]
 * [ovp_carousel style="portrait" category="livestream" limit="8"]
 * [ovp_carousel style="portrait" production_type="films" limit="8"]
 */

if (!defined('ABSPATH')) exit;

class OVP_Carousel {
    
    public function __construct() {
        add_shortcode('ovp_carousel', [$this, 'render_carousel']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_carousel_assets']);
    }
    
    /**
     * Enqueue carousel-specific CSS and JS
     */
    public function enqueue_carousel_assets() {
        // Only enqueue if shortcode is on the page (checked via global)
        global $post;
        if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'ovp_carousel')) {
            wp_enqueue_style(
                'ovp-carousel',
                OVP_PLUGIN_URL . 'assets/css/carousel.css',
                ['opera-video-plugin'],
                filemtime(OVP_PLUGIN_PATH . 'assets/css/carousel.css')
            );
            
            wp_enqueue_script(
                'ovp-carousel',
                OVP_PLUGIN_URL . 'assets/js/carousel.js',
                [],
                filemtime(OVP_PLUGIN_PATH . 'assets/js/carousel.js'),
                true
            );
        }
    }
    
    /**
     * Render carousel shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_carousel($atts) {
        $atts = shortcode_atts([
            'style' => 'landscape',              // hero | landscape | portrait
            'category' => '',                     // video_category slug
            'production_type' => '',              // production_type slug
            'limit' => 8,                         // number of items
            'title' => '',                        // section title
            'view_all_url' => '',                 // custom view all URL
        ], $atts);
        
        // Validate style
        if (!in_array($atts['style'], ['hero', 'landscape', 'portrait'])) {
            return '<!-- Invalid carousel style -->';
        }
        
        // Get items (videos or productions)
        $items = $this->get_carousel_items($atts);
        
        if (empty($items)) {
            return '<!-- No items found for carousel -->';
        }
        
        // Generate view all URL if not provided
        if (empty($atts['view_all_url'])) {
            if (!empty($atts['category'])) {
                $term = get_term_by('slug', $atts['category'], 'video_category');
                if ($term) {
                    $atts['view_all_url'] = get_term_link($term);
                    if (empty($atts['title'])) {
                        $atts['title'] = $term->name;
                    }
                }
            } elseif (!empty($atts['production_type'])) {
                $term = get_term_by('slug', $atts['production_type'], 'production_type');
                if ($term) {
                    $atts['view_all_url'] = get_term_link($term);
                    if (empty($atts['title'])) {
                        $atts['title'] = $term->name;
                    }
                }
            }
        }
        
        // Render based on style
        ob_start();
        
        switch ($atts['style']) {
            case 'hero':
                $this->render_hero_carousel($items, $atts);
                break;
            case 'landscape':
                $this->render_landscape_carousel($items, $atts);
                break;
            case 'portrait':
                $this->render_portrait_carousel($items, $atts);
                break;
        }
        
        return ob_get_clean();
    }
    
    /**
     * Get carousel items (videos or productions)
     * 
     * @param array $atts Shortcode attributes
     * @return array Array of post objects
     */
    private function get_carousel_items($atts) {
        $args = [
            'post_status' => 'publish',
            'posts_per_page' => intval($atts['limit']),
            'orderby' => 'date',
            'order' => 'DESC',
        ];
        
        // Query videos by category
        if (!empty($atts['category'])) {
            $args['post_type'] = 'video';
            $args['tax_query'] = [[
                'taxonomy' => 'video_category',
                'field' => 'slug',
                'terms' => $atts['category'],
            ]];
        }
        // Query productions by type
        elseif (!empty($atts['production_type'])) {
            $args['post_type'] = 'production';
            $args['tax_query'] = [[
                'taxonomy' => 'production_type',
                'field' => 'slug',
                'terms' => $atts['production_type'],
            ]];
        }
        else {
            return [];
        }
        
        $query = new WP_Query($args);
        return $query->posts;
    }
    
    /**
     * Render hero carousel (full-width images)
     */
    private function render_hero_carousel($items, $atts) {
        ?>
        <div class="ovp-hero-carousel" data-carousel="hero">
            <div class="ovp-hero-slides">
                <?php foreach ($items as $index => $item): 
                    $carousel_image = get_post_meta($item->ID, '_ovp_carousel_image', true);
                    if (empty($carousel_image)) continue;
                    $is_active = ($index === 0) ? 'active' : '';
                ?>
                <div class="ovp-hero-slide <?php echo $is_active; ?>" data-slide="<?php echo $index; ?>">
                    <a href="<?php echo get_permalink($item->ID); ?>">
                        <img src="<?php echo esc_url($carousel_image); ?>" alt="<?php echo esc_attr($item->post_title); ?>">
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (count($items) > 1): ?>
            <!-- Navigation Arrows -->
            <button class="ovp-hero-arrow ovp-hero-prev" aria-label="Previous slide">
                <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                    <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                </svg>
            </button>
            <button class="ovp-hero-arrow ovp-hero-next" aria-label="Next slide">
                <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                    <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                </svg>
            </button>
            
            <!-- Navigation Dots -->
            <div class="ovp-hero-dots">
                <?php foreach ($items as $index => $item): 
                    $carousel_image = get_post_meta($item->ID, '_ovp_carousel_image', true);
                    if (empty($carousel_image)) continue;
                    $is_active = ($index === 0) ? 'active' : '';
                ?>
                <button class="ovp-hero-dot <?php echo $is_active; ?>" data-slide="<?php echo $index; ?>" aria-label="Go to slide <?php echo $index + 1; ?>"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Render landscape carousel (video thumbnails)
     */
    private function render_landscape_carousel($items, $atts) {
        ?>
        <div class="ovp-carousel-section ovp-landscape-carousel">
            <?php if (!empty($atts['title']) || !empty($atts['view_all_url'])): ?>
            <div class="ovp-carousel-header">
                <?php if (!empty($atts['title'])): ?>
                <h2 class="ovp-carousel-title"><?php echo esc_html($atts['title']); ?></h2>
                <?php endif; ?>
                <?php if (!empty($atts['view_all_url'])): ?>
                <a href="<?php echo esc_url($atts['view_all_url']); ?>" class="ovp-view-all">View all</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="ovp-carousel-container" data-carousel="landscape">
                <?php if (count($items) > 4): ?>
                <button class="ovp-carousel-arrow ovp-carousel-prev" aria-label="Previous">
                    <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                        <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                    </svg>
                </button>
                <?php endif; ?>
                
                <div class="ovp-carousel-track">
                    <?php foreach ($items as $item): 
                        $this->render_landscape_card($item);
                    endforeach; ?>
                </div>
                
                <?php if (count($items) > 4): ?>
                <button class="ovp-carousel-arrow ovp-carousel-next" aria-label="Next">
                    <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                        <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                    </svg>
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render portrait carousel (poster cards)
     */
    private function render_portrait_carousel($items, $atts) {
        ?>
        <div class="ovp-carousel-section ovp-portrait-carousel">
            <?php if (!empty($atts['title']) || !empty($atts['view_all_url'])): ?>
            <div class="ovp-carousel-header">
                <?php if (!empty($atts['title'])): ?>
                <h2 class="ovp-carousel-title"><?php echo esc_html($atts['title']); ?></h2>
                <?php endif; ?>
                <?php if (!empty($atts['view_all_url'])): ?>
                <a href="<?php echo esc_url($atts['view_all_url']); ?>" class="ovp-view-all">View all</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="ovp-carousel-container" data-carousel="portrait">
                <?php if (count($items) > 4): ?>
                <button class="ovp-carousel-arrow ovp-carousel-prev" aria-label="Previous">
                    <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                        <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                    </svg>
                </button>
                <?php endif; ?>
                
                <div class="ovp-carousel-track">
                    <?php foreach ($items as $item): 
                        $this->render_portrait_card($item);
                    endforeach; ?>
                </div>
                
                <?php if (count($items) > 4): ?>
                <button class="ovp-carousel-arrow ovp-carousel-next" aria-label="Next">
                    <svg viewBox="-4.5 0 20 20" xmlns="http://www.w3.org/2000/svg" fill="#ffffff">
                        <path d="M370.39,6519 L369,6520.406 L377.261,6529.013 L376.38,6529.931 L376.385,6529.926 L369.045,6537.573 L370.414,6539 C372.443,6536.887 378.107,6530.986 380,6529.013 C378.594,6527.547 379.965,6528.976 370.39,6519" transform="translate(56, 160) translate(-425, -6679)"/>
                    </svg>
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render landscape video card (16:9 thumbnail) - matches single-video.php structure
     */
    private function render_landscape_card($video) {
        $access_level = get_post_meta($video->ID, '_ovp_access_level', true) ?: 'free';
        $has_access = ovp_user_can_access($video->ID);
        $thumbnail = get_post_meta($video->ID, '_ovp_video_thumbnail', true);
        $duration = get_post_meta($video->ID, '_ovp_video_duration', true);
        $categories = get_the_terms($video->ID, 'video_category');
        $is_primary = false; // Could check for primary flag if needed
        ?>
        <article class="ovp-video-card <?php echo $has_access ? 'accessible' : 'restricted'; ?> <?php echo $is_primary ? 'is-primary' : ''; ?>">
            <a href="<?php echo get_permalink($video->ID); ?>" class="ovp-video-link">
                <div class="ovp-video-thumbnail">
                    <?php if ($thumbnail): ?>
                        <img src="<?php echo esc_url($thumbnail); ?>" alt="<?php echo esc_attr($video->post_title); ?>">
                    <?php else: ?>
                        <div class="ovp-no-thumb">
                            <span class="ovp-video-icon">🎬</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($is_primary): ?>
                        <div class="ovp-primary-badge">Featured</div>
                    <?php endif; ?>
                    
                    <?php if ($duration): ?>
                        <div class="ovp-duration-overlay"><?php echo gmdate('H:i:s', $duration); ?></div>
                    <?php endif; ?>
                    
                    <?php if (ovp_should_show_lock($access_level, $has_access)): 
                        $lock_class = ovp_get_lock_class($access_level);
                    ?>
                        <div class="ovp-lock-overlay <?php echo esc_attr($lock_class); ?>">
                            <span class="ovp-lock-badge">🔒</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Hover Details Overlay -->
                    <div class="ovp-hover-details">
                        <div class="ovp-hover-info">
                            <h3><?php echo esc_html($video->post_title); ?></h3>
                            
                            <?php if ($categories && !is_wp_error($categories)): ?>
                                <div class="ovp-hover-categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <span class="ovp-category-tag"><?php echo esc_html($cat->name); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="ovp-hover-access">
                                <?php if ($has_access): ?>
                                    <span class="ovp-watch-btn">▶ Watch</span>
                                <?php else: ?>
                                    <span class="ovp-restricted-btn">🔒 <?php echo ovp_get_access_label_short($access_level); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </article>
        <?php
    }
    
    /**
     * Render portrait card (2:3 poster) - matches poster-grid.php structure
     */
    private function render_portrait_card($item) {
        $post_type = get_post_type($item->ID);
        $is_video = ($post_type === 'video');
        $access_level = get_post_meta($item->ID, '_ovp_access_level', true) ?: 'free';
        $has_access = ovp_user_can_access($item->ID);
        
        // Get image - priority: featured image > video thumbnail
        $image_url = '';
        if (has_post_thumbnail($item->ID)) {
            $image_url = get_the_post_thumbnail_url($item->ID, 'large');
        } elseif ($is_video) {
            $video_thumbnail = get_post_meta($item->ID, '_ovp_video_thumbnail', true);
            if ($video_thumbnail) {
                $image_url = $video_thumbnail;
            }
        }
        
        // Get video-specific data
        $duration = $is_video ? get_post_meta($item->ID, '_ovp_video_duration', true) : null;
        $production_id = $is_video ? get_post_meta($item->ID, '_ovp_production_id', true) : null;
        $production_title = '';
        $production_composer = '';
        
        if ($production_id) {
            $production = get_post($production_id);
            if ($production) {
                $production_title = $production->post_title;
                $production_composer = get_post_meta($production_id, '_ovp_composer', true);
            }
        }
        
        $categories = get_the_terms($item->ID, 'video_category');
        ?>
        <article class="ovp-livestream-card <?php echo $has_access ? 'accessible' : 'restricted'; ?>">
            <a href="<?php echo get_permalink($item->ID); ?>" class="ovp-card-link">
                <div class="ovp-card-image">
                    <?php if ($image_url): ?>
                        <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($item->post_title); ?>">
                    <?php else: ?>
                        <div class="ovp-placeholder-image">
                            <span class="ovp-video-icon">🎭</span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (ovp_should_show_lock($access_level, $has_access)): 
                        $lock_class = ovp_get_lock_class($access_level);
                    ?>
                        <div class="ovp-access-overlay <?php echo esc_attr($lock_class); ?>">
                            <span class="ovp-lock-icon">🔒</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Hover Overlay with Details -->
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
                            
                            <?php if ($item->post_excerpt): ?>
                                <div class="ovp-hover-description">
                                    <?php echo wpautop($item->post_excerpt); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($categories && !is_wp_error($categories)): ?>
                                <div class="ovp-hover-categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <span class="ovp-category-tag"><?php echo esc_html($cat->name); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="ovp-hover-access">
                                <?php if ($has_access): ?>
                                    <span class="ovp-access-granted">▶ Watch Now</span>
                                <?php else: ?>
                                    <span class="ovp-access-required">🔒 <?php echo ovp_get_access_label_short($access_level); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ovp-card-title">
                    <h2><?php echo esc_html($item->post_title); ?></h2>
                </div>
            </a>
        </article>
        <?php
    }
}

// Initialize
new OVP_Carousel();
