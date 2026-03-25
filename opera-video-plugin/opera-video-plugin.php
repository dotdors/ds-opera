<?php
/**
 * Plugin Name: Opera Video Plugin
 * Description: Custom plugin to manage productions and related videos with access control.
 * Version: 0.2
 * Author: Dandysite
 * Requires PHP: 7.4
 * Requires at least: 5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define('OVP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('OVP_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('OVP_VERSION', '0.2');

// Include required files
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-cpt.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-videos.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-access.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-settings.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-import.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-editor.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-templates.php';
require_once OVP_PLUGIN_PATH . 'includes/class-vimeo-utility.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-production-sponsors.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-frontend-login.php';
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-search.php'; 
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-carousel.php';


// Include test mode for POC (remove when membership plugin installed)
require_once OVP_PLUGIN_PATH . 'includes/class-ovp-test-mode.php';

// Initialize the plugin
class Opera_Video_Plugin {
    
    public function __construct() {
        add_action('init', [$this, 'init']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }
    
    public function init() {
        // Plugin initialization
        do_action('ovp_init');
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style(
            'opera-video-plugin', 
            OVP_PLUGIN_URL . 'assets/css/frontend.css', 
            ['ds-custom-styles'], 
            filemtime(OVP_PLUGIN_PATH . 'assets/css/frontend.css')
        );
        
        // Enqueue Vimeo Player API if needed
        if (is_singular(['video', 'production'])) {
            wp_enqueue_script('vimeo-player', 'https://player.vimeo.com/api/player.js', [], null, true);
        }
        
        // Auto-hide header on single video pages
        if (is_singular('video')) {
            wp_enqueue_script(
                'ovp-video-header',
                OVP_PLUGIN_URL . 'assets/js/video-header.js',
                [], // No dependencies
                filemtime(OVP_PLUGIN_PATH . 'assets/js/video-header.js'),
                true // Load in footer
            );
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        if (in_array($hook, ['post.php', 'post-new.php'])) {
            global $post_type;
            if (in_array($post_type, ['video', 'production'])) {
                wp_enqueue_script(
                    'ovp-admin', 
                    OVP_PLUGIN_URL . 'assets/js/admin.js', 
                    ['jquery'], 
                    filemtime(OVP_PLUGIN_PATH . 'assets/js/admin.js'), 
                    true
                );
                wp_localize_script('ovp-admin', 'ovp_admin', [
                    'ajaxurl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('ovp_admin_nonce')
                ]);
            }
        }
    }
    
    public function activate() {
        // Flush rewrite rules to ensure CPT URLs work
        flush_rewrite_rules();
        
        // Create default video categories
        $this->create_default_categories();
        
        // Create default production types
        if (function_exists('ovp_create_default_production_types')) {
            ovp_create_default_production_types();
        }
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    private function create_default_categories() {
        $default_categories = [
            'Featured' => 'Videos featured in hero carousel',
            'What\'s New' => 'Recently added videos',
            'LiveStream' => 'Live streaming performances and events',
            'Extras' => 'Behind-the-scenes content and extras',
            'Podcast' => 'Audio and video podcasts',
            'Trailer' => 'Promotional trailers and previews',
            'Archive' => 'Historical and archived performances'
        ];
        
        foreach ($default_categories as $name => $description) {
            if (!term_exists($name, 'video_category')) {
                wp_insert_term($name, 'video_category', [
                    'description' => $description
                ]);
            }
        }
    }
}

// Initialize the plugin
new Opera_Video_Plugin();

/**
 * Admin Access Restrictions
 * Limit WordPress dashboard and admin bar to users with manage_options capability
 */
add_filter('show_admin_bar', function($show) {
    return current_user_can('manage_options') ? $show : false;
});

add_action('admin_init', function() {
    if (!current_user_can('manage_options') && !wp_doing_ajax()) {
        wp_redirect(home_url());
        exit;
    }
});

// Helper functions for theme developers
function ovp_get_production_videos($production_id) {
    return get_posts([
        'post_type' => 'video',
        'meta_key' => '_ovp_production_id',
        'meta_value' => $production_id,
        'numberposts' => -1,
        'post_status' => 'publish'
    ]);
}

function ovp_user_can_access($post_id, $user_id = null) {
    if (class_exists('OVP_Access_Control')) {
        $access_control = new OVP_Access_Control();
        return $access_control->user_has_access($post_id, $user_id);
    }
    return true; // Fallback to open access
}

function ovp_get_video_embed($post_id) {
    $oembed_html = get_post_meta($post_id, '_ovp_oembed_html', true);
    if ($oembed_html) {
        return '<div class="ovp-video-player">' . $oembed_html . '</div>';
    }
    
    $video_id = get_post_meta($post_id, '_ovp_vimeo_id', true);
    if ($video_id) {
        return '<div class="ovp-video-player"><iframe src="https://player.vimeo.com/video/' . esc_attr($video_id) . '" width="100%" height="480" frameborder="0" allowfullscreen></iframe></div>';
    }
    
    return '';
}

/**
 * Helper Functions for Opera Video Plugin Templates
 * With improved error handling and fallbacks
 */

/**
 * Helper function to get access level label for display
 * Used across all templates for consistency
 * 
 * @param string $access_level The access level (public, free, paid, premium, admin)
 * @return string The display label
 */
if (!function_exists('ovp_get_access_label')) {
    function ovp_get_access_label($access_level) {
        if (empty($access_level)) {
            error_log('OVP Warning: ovp_get_access_label called with empty access level');
            return 'Free Members';
        }
        
        $labels = [
            'public' => 'Public',
            'free' => 'Free Members',
            'paid' => 'Paid Members',
            'premium' => 'Premium Members',
            'admin' => 'Admin Only'
        ];
        
        if (!isset($labels[$access_level])) {
            error_log("OVP Warning: Unknown access level '{$access_level}' in ovp_get_access_label");
        }
        
        return $labels[$access_level] ?? 'Free Members';
    }
}

/**
 * Get short access label for badges/tags
 * UPDATED: Ensure consistency across all templates
 */
if (!function_exists('ovp_get_access_label_short')) {
    function ovp_get_access_label_short($access_level) {
        if (empty($access_level)) {
            error_log('OVP Warning: ovp_get_access_label_short called with empty access level');
            return 'Login Required';
        }
        
        $labels = [
            'public' => 'Public',
            'free' => 'Login Required',
            'paid' => 'Members Only',
            'premium' => 'Premium',
            'admin' => 'Restricted'
        ];
        
        if (!isset($labels[$access_level])) {
            error_log("OVP Warning: Unknown access level '{$access_level}' in ovp_get_access_label_short");
        }
        
        return $labels[$access_level] ?? 'Login Required';
    }
}

/**
 * Helper function to check if lock icon should display
 * PUBLIC videos never get locks
 * 
 * @param string $access_level The access level
 * @param bool $has_access Whether the user has access
 * @return bool Whether to show the lock
 */
if (!function_exists('ovp_should_show_lock')) {
    function ovp_should_show_lock($access_level, $has_access) {
        // Validate inputs
        if (!is_string($access_level)) {
            error_log('OVP Warning: ovp_should_show_lock called with non-string access_level');
            $access_level = 'free';
        }
        
        if (!is_bool($has_access)) {
            error_log('OVP Warning: ovp_should_show_lock called with non-boolean has_access');
            $has_access = false;
        }
        
        // PUBLIC content = no lock ever
        if ($access_level === 'public') {
            return false;
        }
        
        // Has access = no lock
        if ($has_access) {
            return false;
        }
        
        // Otherwise show lock
        return true;
    }
}

/**
 * Helper function to get lock icon class
 * Different colors for different access levels
 * 
 * @param string $access_level The access level
 * @return string CSS class for the lock
 */
if (!function_exists('ovp_get_lock_class')) {
    function ovp_get_lock_class($access_level) {
        if (empty($access_level)) {
            error_log('OVP Warning: ovp_get_lock_class called with empty access level');
            return 'ovp-lock-free';
        }
        
        if ($access_level === 'paid') {
            return is_user_logged_in() ? 'ovp-lock-paid' : 'ovp-lock-free';
        }
        
        return 'ovp-lock-free'; // Default white/light lock
    }
}

/**
 * Admin notice when helper functions are missing
 * This prevents the fatal error and shows a useful message
 */
if (!function_exists('ovp_helper_functions_missing_notice')) {
    function ovp_helper_functions_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><strong>Opera Video Plugin Error:</strong> Helper functions are not loaded. Please ensure all helper functions are added to <code>opera-video-plugin.php</code>.</p>
        </div>
        <?php
    }
}

// Check if we're in admin and functions are working
if (is_admin() && !function_exists('ovp_get_access_label')) {
    add_action('admin_notices', 'ovp_helper_functions_missing_notice');
}

/**
 * Example usage in templates:
 * 
 * <?php 
 * $access_level = get_post_meta($video->ID, '_ovp_access_level', true) ?: 'free';
 * $has_access = ovp_user_can_access($video->ID);
 * 
 * // Display badge
 * echo ovp_get_access_label($access_level);
 * 
 * // Show lock if needed
 * if (ovp_should_show_lock($access_level, $has_access)) {
 *     $lock_class = ovp_get_lock_class($access_level);
 *     echo '<div class="ovp-access-overlay ' . $lock_class . '">';
 *     echo '<span class="ovp-lock-icon">🔒</span>';
 *     echo '</div>';
 * }
 * ?>
 */

/**
 * Get restricted content message for video overlay pages
 *  Context-aware messaging for single video/production pages
 * 
 * @param string $access_level The access level (public, free, paid)
 * @param bool $is_logged_in Whether user is logged in
 * @param bool $has_access Whether user has access
 * @return array ['title' => string, 'message' => string, 'show_signin' => bool, 'show_subscribe' => bool, 'show_upgrade' => bool]
 */
if (!function_exists('ovp_get_restricted_content_message')) {
    function ovp_get_restricted_content_message($access_level, $is_logged_in, $has_access) {
        // User has access - shouldn't see this message
        if ($has_access) {
            return [
                'title' => '',
                'message' => '',
                'show_signin' => false,
                'show_subscribe' => false,
                'show_upgrade' => false
            ];
        }
        
        // FREE content - just needs to log in
        if ($access_level === 'free') {
            if (!$is_logged_in) {
                return [
                    'title' => 'Sign In Required',
                    'message' => 'Sign in to watch this video.',
                    'show_signin' => true,
                    'show_subscribe' => false,
                    'show_upgrade' => false
                ];
            }
        }
        
        // PAID content
        if ($access_level === 'paid') {
            if (!$is_logged_in) {
                return [
                    'title' => 'All Access Pass Required',
                    'message' => 'Get our All Access Pass to watch this video and more on The Atlanta Opera Film Studio.',
                    'show_signin' => true,
                    'show_subscribe' => true,
                    'show_upgrade' => false
                ];
            } else {
                // Logged in but doesn't have paid access
                return [
                    'title' => 'All Access Pass Required',
                    'message' => 'Get our All Access Pass to watch this video and more on The Atlanta Opera Film Studio.',
                    'show_signin' => false,
                    'show_subscribe' => false,
                    'show_upgrade' => true
                ];
            }
        }
        
        // Default fallback
        return [
            'title' => 'Access Required',
            'message' => 'This content requires special access.',
            'show_signin' => !$is_logged_in,
            'show_subscribe' => false,
            'show_upgrade' => $is_logged_in
        ];
    }
}

/**
 * Get standalone login page message
 * Messaging for standalone login pages
 * 
 * @param bool $is_logged_in Whether user is logged in
 * @param bool $is_paid_member Whether user has paid membership
 * @return array ['title' => string, 'message' => string, 'show_form' => bool, 'show_upgrade' => bool, 'show_signup_link' => bool]
 */
if (!function_exists('ovp_get_standalone_login_message')) {
    function ovp_get_standalone_login_message($is_logged_in, $is_paid_member) {
        // Not logged in
        if (!$is_logged_in) {
            return [
                'title' => '',
                'message' => '',
                'show_form' => true,
                'show_upgrade' => false,
                'show_signup_link' => true,
                'show_thanks' => false
            ];
        }
        
        // Logged in - check membership level
        if ($is_paid_member) {
            return [
                'title' => 'Thank You!',
                'message' => 'Thank you for supporting The Atlanta Opera Film Studio.',
                'show_form' => false,
                'show_upgrade' => false,
                'show_signup_link' => false,
                'show_thanks' => true
            ];
        }
        
        // Logged in but free user
        return [
            'title' => 'Upgrade to All Access',
            'message' => 'Get our All Access Pass to watch all our great videos on The Atlanta Opera Film Studio.',
            'show_form' => false,
            'show_upgrade' => true,
            'show_signup_link' => false,
            'show_thanks' => false
        ];
    }
}
