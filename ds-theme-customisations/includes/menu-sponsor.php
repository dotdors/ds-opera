<?php
/**
 * Menu Sponsor Display
 * Shows site sponsor in bottom-left when menu opens (desktop only)
 */

class DS_Menu_Sponsor {
    
    public function __construct() {
        add_action('wp_footer', [$this, 'output_menu_sponsor']);
    }
    
    /**
     * Output sponsor HTML to footer
     */
    public function output_menu_sponsor() {
        // Skip on mobile
        if (wp_is_mobile()) {
            return;
        }
        
        // Get site sponsor (function from opera-video-plugin)
        if (!function_exists('ovp_get_site_sponsor')) {
            return;
        }
        
        $sponsor = ovp_get_site_sponsor();
        
        if (!$sponsor || !$sponsor['logo_url']) {
            return;
        }
        
        ?>
        <div class="menu-sponsor-slide">
            <?php if ($sponsor['link']): ?>
                <a href="<?php echo esc_url($sponsor['link']); ?>" 
                   target="_blank" 
                   rel="noopener noreferrer" 
                   class="menu-sponsor-link">
                    <img src="<?php echo esc_url($sponsor['logo_url']); ?>" 
                         alt="<?php echo esc_attr($sponsor['name']); ?>" 
                         class="menu-sponsor-logo">
                </a>
            <?php else: ?>
                <img src="<?php echo esc_url($sponsor['logo_url']); ?>" 
                     alt="<?php echo esc_attr($sponsor['name']); ?>" 
                     class="menu-sponsor-logo">
            <?php endif; ?>
        </div>
        <?php
    }
}

// Initialize
new DS_Menu_Sponsor();