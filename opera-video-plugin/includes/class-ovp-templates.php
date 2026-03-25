<?php
// includes/class-ovp-templates.php
// Template system for Opera Video Plugin

class OVP_Template_System {
    
    public function __construct() {
        // Single post type templates
        add_filter('single_template', [$this, 'load_single_templates']);
        
        // Archive templates
        add_filter('archive_template', [$this, 'load_archive_templates']);
        
        // Taxonomy templates
        add_filter('taxonomy_template', [$this, 'load_taxonomy_templates']);
       
        // Add body classes
        add_filter('body_class', [$this, 'add_body_classes']);
    }
    
    /**
     * Load single post type templates (video and production)
     */
    public function load_single_templates($template) {
        if (is_singular('video')) {
            return $this->locate_plugin_template('single-video.php', $template);
        }
        
        if (is_singular('production')) {
            return $this->locate_plugin_template('single-production.php', $template);
        }
        
        return $template;
    }
    
    /**
     * Load archive templates (video and production)
     */
    public function load_archive_templates($template) {
        if (is_post_type_archive('video')) {
            return $this->locate_plugin_template('archive-video.php', $template);
        }
        
        if (is_post_type_archive('production')) {
            return $this->locate_plugin_template('archive-production.php', $template);
        }
        
        return $template;
    }
    
    /**
     * Load taxonomy templates (video_category and production_type)
     */
    public function load_taxonomy_templates($template) {
        // Video category taxonomy
        if (is_tax('video_category')) {
            $term = get_queried_object();
            
            // Special handling for livestream category (most specific first)
            if ($term && $term->slug === 'livestream') {
                $livestream_template = $this->locate_plugin_template('taxonomy-video_category-livestream.php', false);
                if ($livestream_template) {
                    return $livestream_template;
                }
            }
            
            // General video category template
            return $this->locate_plugin_template('taxonomy-video_category.php', $template);
        }
        
        // Production type taxonomy
        if (is_tax('production_type')) {
            return $this->locate_plugin_template('taxonomy-production_type.php', $template);
        }
        
        return $template;
    }
    
    /**
     * Add custom body classes for video plugin pages
     */
    public function add_body_classes($classes) {
        // Single video or production
        if (is_singular('video')) {
            $classes[] = 'ovp-single-page';
            $classes[] = 'ovp-video-page';
        }
        
        if (is_singular('production')) {
            $classes[] = 'ovp-single-page';
            $classes[] = 'ovp-production-page';
        }
        
        // Archive pages
        if (is_post_type_archive('video')) {
            $classes[] = 'ovp-archive-page';
            $classes[] = 'ovp-video-archive';
        }
        
        if (is_post_type_archive('production')) {
            $classes[] = 'ovp-archive-page';
            $classes[] = 'ovp-production-archive';
        }
        
        // Taxonomy archives
        if (is_tax('video_category')) {
            $classes[] = 'ovp-archive-page';
            $classes[] = 'ovp-video-category-archive';
        }
        
        if (is_tax('production_type')) {
            $classes[] = 'ovp-archive-page';
            $classes[] = 'ovp-production-type-archive';
        }
        
        return $classes;
    }
    
    /**
     * DRY helper: Locate plugin template with theme override support
     * 
     * @param string $template_name The template filename (e.g., 'single-video.php')
     * @param string|false $fallback The fallback template to return if not found
     * @return string The located template path
     */
    private function locate_plugin_template($template_name, $fallback = false) {
        // Check theme first (allows theme to override)
        $theme_template = locate_template([$template_name]);
        if ($theme_template) {
            return $theme_template;
        }
        
        // Check plugin templates directory
        $plugin_template = plugin_dir_path(dirname(__FILE__)) . 'templates/' . $template_name;
        if (file_exists($plugin_template)) {
            return $plugin_template;
        }
        
        // Return fallback (original template) if provided
        return $fallback ? $fallback : $plugin_template;
    }
    
    /**
     * Helper function to get template part from plugin
     * Used by templates to include parts like video-grid.php
     * 
     * @param string $template_name Template name without .php (e.g., 'poster-grid')
     * @param array $variables Optional variables to pass to template
     */
    public static function get_template_part($template_name, $variables = []) {
        $template_path = plugin_dir_path(dirname(__FILE__)) . 'templates/parts/' . $template_name . '.php';
        
        if (file_exists($template_path)) {
            // Extract variables for use in template
            if (!empty($variables)) {
                extract($variables);
            }
            
            include $template_path;
        }
    }
}

// Initialize the template system
new OVP_Template_System();
