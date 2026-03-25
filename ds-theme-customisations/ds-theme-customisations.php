<?php
/**
 * Plugin Name: DS Theme Customizations
 * Description: Site-specific customizations and overrides
 * Version: 3.2.0
 * Author: Dabbled Studios
 * Author URI: https://dabbledstudios.com/
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main Theme Customizations Class
 */
final class DS_Theme_Customizations {

    /**
     * Plugin version
     */
    const VERSION = '3.2.0';

    /**
     * Plugin directory path
     */
    private $plugin_path;

    /**
     * Plugin directory URL
     */
    private $plugin_url;

    /**
     * Set up the plugin
     */
    public function __construct() {
        $this->plugin_path = plugin_dir_path(__FILE__);
        $this->plugin_url = plugin_dir_url(__FILE__);
        
        add_action('init', [$this, 'init'], -1);
        
        // Load custom functions if file exists
        $functions_file = $this->plugin_path . 'includes/functions.php';
        if (file_exists($functions_file)) {
            require_once $functions_file;
        }
          // Load menu sponsor functionality (opera)
        $menu_sponsor_file = $this->plugin_path . 'includes/menu-sponsor.php';
        if (file_exists($menu_sponsor_file)) {
            require_once $menu_sponsor_file;
        }
        
        // Load spotlight settings
        $spotlight_settings_file = $this->plugin_path . 'includes/settings-spotlight.php';
        if (file_exists($spotlight_settings_file)) {
            require_once $spotlight_settings_file;
        }
    }
  
    /**
     * Initialize plugin
     */
    public function init() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_styles'], 999);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_filter('template_include', [$this, 'load_custom_templates'], 11);
        
        // Only add WooCommerce filter if WooCommerce is active
        if (class_exists('WooCommerce')) {
            add_filter('wc_get_template', [$this, 'load_wc_templates'], 11, 5);
        }
    }

    /**
     * Enqueue custom styles
     */
    public function enqueue_styles() {
        // Main plugin styles
        $css_file = $this->plugin_path . 'assets/plugin-style.css';
        if (file_exists($css_file)) {
            wp_enqueue_style(
                'ds-custom-styles',
                $this->plugin_url . 'assets/plugin-style.css',
                ['dsp-style'], // Ensure it loads after theme styles
                filemtime($css_file)
            );
        }
        
        // Menu slide styles
        $menu_css = $this->plugin_path . 'assets/menu-slide.css';
        if (file_exists($menu_css)) {
            wp_enqueue_style(
                'ds-menu-slide',
                $this->plugin_url . 'assets/menu-slide.css',
                ['ds-custom-styles'],
                filemtime($menu_css)
            );
        }
    }

    /**
     * Enqueue custom scripts
     */
    public function enqueue_scripts() {
        // Main custom JS
        $js_file = $this->plugin_path . 'assets/custom.js';
        if (file_exists($js_file)) {
            wp_enqueue_script(
                'ds-custom-js',
                $this->plugin_url . 'assets/custom.js',
                ['jquery'],
                filemtime($js_file),
                true
            );
        }

        // Menu slide JS - MUST load after theme's main.js
        $menu_js = $this->plugin_path . 'assets/menu-slide.js';
        if (file_exists($menu_js)) {
            wp_enqueue_script(
                'ds-menu-slide',
                $this->plugin_url . 'assets/menu-slide.js',
                [], // No dependencies - vanilla JS
                filemtime($menu_js),
                true // Load in footer
            );
        }

        // Homepage-specific JS
        if (is_front_page()) {
            $home_js = $this->plugin_path . 'assets/home.js';
            if (file_exists($home_js)) {
                wp_enqueue_script(
                    'ds-home-js',
                    $this->plugin_url . 'assets/home.js',
                    ['jquery'],
                    filemtime($home_js),
                    true
                );
            }
        }
    }

    /**
     * Load custom templates
     */
    public function load_custom_templates($template) {
        $custom_template = $this->plugin_path . 'templates/' . basename($template);
        
        if (file_exists($custom_template)) {
            return $custom_template;
        }

        return $template;
    }

    /**
     * Load custom WooCommerce templates
     */
    public function load_wc_templates($located, $template_name, $args, $template_path, $default_path) {
        $custom_template = $this->plugin_path . 'templates/woocommerce/' . $template_name;

        if (file_exists($custom_template)) {
            return $custom_template;
        }

        return $located;
    }

    /**
     * Get plugin version
     */
    public function get_version() {
        return self::VERSION;
    }

    /**
     * Get plugin path
     */
    public function get_plugin_path() {
        return $this->plugin_path;
    }

    /**
     * Get plugin URL
     */
    public function get_plugin_url() {
        return $this->plugin_url;
    }
}

/**
 * Initialize the plugin
 */
function ds_theme_customizations() {
    return new DS_Theme_Customizations();
}

// Start the plugin
add_action('plugins_loaded', 'ds_theme_customizations');

/**
 * Global access function
 */
function get_ds_customizations() {
    return ds_theme_customizations();
}

// Enqueue logo overlay assets on homepage only
function opera_enqueue_logo_overlay_assets() {
    // Only load on homepage
    if (is_front_page() || is_home()) {
        $plugin_path = plugin_dir_path(__FILE__);
        
        // Enqueue CSS with filemtime cache busting
        $css_file = $plugin_path . 'assets/logo-overlay.css';
        if (file_exists($css_file)) {
            wp_enqueue_style(
                'opera-logo-overlay',
                plugin_dir_url(__FILE__) . 'assets/logo-overlay.css',
                array(),
                filemtime($css_file)
            );
        }
        
        // Enqueue JavaScript with filemtime cache busting
        $js_file = $plugin_path . 'assets/logo-overlay.js';
        if (file_exists($js_file)) {
            wp_enqueue_script(
                'opera-logo-overlay',
                plugin_dir_url(__FILE__) . 'assets/logo-overlay.js',
                array(),
                filemtime($js_file),
                true
            );
            
            // Pass the correct logo path to JavaScript
            $logo_url = get_template_directory_uri() . '/assets/images/logo.svg';
            wp_localize_script('opera-logo-overlay', 'operaLogoData', array(
                'logoUrl' => $logo_url,
                'themeDir' => get_template_directory_uri()
            ));
        }
    }
}
add_action('wp_enqueue_scripts', 'opera_enqueue_logo_overlay_assets');

function custom_spotlight_scripts() {
    $plugin_path = plugin_dir_path(__FILE__);
    
    // Enqueue CSS with filemtime cache busting
    $css_file = $plugin_path . 'assets/spotlight.css';
    if (file_exists($css_file)) {
        wp_enqueue_style(
            'custom-spotlight-css',
            plugin_dir_url(__FILE__) . 'assets/spotlight.css',
            array(),
            filemtime($css_file)
        );
    }

    // Enqueue JS with filemtime cache busting
    $js_file = $plugin_path . 'assets/spotlight-v2.js';
    if (file_exists($js_file)) {
        wp_enqueue_script(
            'custom-spotlight-js',
            plugin_dir_url(__FILE__) . 'assets/spotlight-v2.js',
            array(),
            filemtime($js_file),
            true
        );
        
        // Pass spotlight settings to JavaScript
        if (class_exists('DS_Spotlight_Settings')) {
            $settings = DS_Spotlight_Settings::get_settings();
            wp_localize_script('custom-spotlight-js', 'dsSpotlightSettings', $settings);
        }
    }
}
add_action('wp_enqueue_scripts', 'custom_spotlight_scripts');