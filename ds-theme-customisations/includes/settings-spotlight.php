<?php
/**
 * Spotlight Settings
 * 
 * Admin settings page for spotlight cursor effect configuration
 */

if (!defined('ABSPATH')) {
    exit;
}

class DS_Spotlight_Settings {
    
    /**
     * Option group and page slug
     */
    const OPTION_GROUP = 'ds_spotlight_settings';
    const PAGE_SLUG = 'ds-spotlight-settings';
    
    /**
     * Initialize settings
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }
    
    /**
     * Add settings page to admin menu
     */
    public function add_settings_page() {
        add_options_page(
            'Spotlight Settings',
            'Spotlight Effect',
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_settings_page']
        );
    }
    
    /**
     * Register settings and fields
     */
    public function register_settings() {
        // Register settings
        register_setting(self::OPTION_GROUP, 'ds_spotlight_default_mode', [
            'type' => 'string',
            'default' => 'spotlight',
            'sanitize_callback' => [$this, 'sanitize_mode']
        ]);
        
        register_setting(self::OPTION_GROUP, 'ds_spotlight_fuzzy_brightness', [
            'type' => 'number',
            'default' => 1.8,
            'sanitize_callback' => [$this, 'sanitize_brightness']
        ]);
        
        register_setting(self::OPTION_GROUP, 'ds_spotlight_fuzzy_size', [
            'type' => 'integer',
            'default' => 150,
            'sanitize_callback' => [$this, 'sanitize_size']
        ]);
        
        // Add settings section
        add_settings_section(
            'ds_spotlight_main',
            'Spotlight Effect Configuration',
            [$this, 'render_section_description'],
            self::PAGE_SLUG
        );
        
        // Default mode field
        add_settings_field(
            'ds_spotlight_default_mode',
            'Default Mode',
            [$this, 'render_mode_field'],
            self::PAGE_SLUG,
            'ds_spotlight_main'
        );
        
        // Fuzzy brightness field
        add_settings_field(
            'ds_spotlight_fuzzy_brightness',
            'Fuzzy Mode Brightness',
            [$this, 'render_brightness_field'],
            self::PAGE_SLUG,
            'ds_spotlight_main'
        );
        
        // Fuzzy size field
        add_settings_field(
            'ds_spotlight_fuzzy_size',
            'Fuzzy Mode Circle Size',
            [$this, 'render_size_field'],
            self::PAGE_SLUG,
            'ds_spotlight_main'
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Show success message if settings were saved
        if (isset($_GET['settings-updated'])) {
            add_settings_error(
                'ds_spotlight_messages',
                'ds_spotlight_message',
                'Settings Saved',
                'updated'
            );
        }
        
        settings_errors('ds_spotlight_messages');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields(self::OPTION_GROUP);
                do_settings_sections(self::PAGE_SLUG);
                submit_button('Save Settings');
                ?>
            </form>
            
            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <h2>Testing the Effect</h2>
                <p>To manually test different modes in the browser console:</p>
                <code style="display: block; background: #f0f0f0; padding: 10px; margin: 10px 0;">
                    window.toggleCursorEffect("spotlight"); // Hard edge<br>
                    window.toggleCursorEffect("fuzzy");     // Soft edge<br>
                    window.toggleCursorEffect(null);        // Off
                </code>
                <p><em>Note: Effect only appears on desktop (768px+ width)</em></p>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render section description
     */
    public function render_section_description() {
        echo '<p>Configure the cursor spotlight effect that appears on desktop devices (768px and wider).</p>';
    }
    
    /**
     * Render mode selection field
     */
    public function render_mode_field() {
        $value = get_option('ds_spotlight_default_mode', 'spotlight');
        ?>
        <select name="ds_spotlight_default_mode" id="ds_spotlight_default_mode">
            <option value="spotlight" <?php selected($value, 'spotlight'); ?>>Spotlight (Hard Edge)</option>
            <option value="fuzzy" <?php selected($value, 'fuzzy'); ?>>Fuzzy (Soft Edge)</option>
            <option value="off" <?php selected($value, 'off'); ?>>Off (Disabled)</option>
        </select>
        <p class="description">Select the default spotlight mode for desktop users</p>
        <?php
    }
    
    /**
     * Render brightness field
     */
    public function render_brightness_field() {
        $value = get_option('ds_spotlight_fuzzy_brightness', 1.8);
        ?>
        <input 
            type="number" 
            name="ds_spotlight_fuzzy_brightness" 
            id="ds_spotlight_fuzzy_brightness"
            value="<?php echo esc_attr($value); ?>"
            step="0.1"
            min="1.0"
            max="3.0"
            style="width: 100px;"
        />
        <p class="description">Brightness multiplier for fuzzy mode (1.0 to 3.0, default: 1.8). Higher = brighter spotlight.</p>
        <?php
    }
    
    /**
     * Render size field
     */
    public function render_size_field() {
        $value = get_option('ds_spotlight_fuzzy_size', 150);
        ?>
        <input 
            type="number" 
            name="ds_spotlight_fuzzy_size" 
            id="ds_spotlight_fuzzy_size"
            value="<?php echo esc_attr($value); ?>"
            step="10"
            min="50"
            max="500"
            style="width: 100px;"
        /> px
        <p class="description">Circle radius for fuzzy mode in pixels (50 to 500, default: 150). Larger = bigger spotlight area.</p>
        <?php
    }
    
    /**
     * Sanitize mode value
     */
    public function sanitize_mode($value) {
        $allowed = ['spotlight', 'fuzzy', 'off'];
        return in_array($value, $allowed) ? $value : 'spotlight';
    }
    
    /**
     * Sanitize brightness value
     */
    public function sanitize_brightness($value) {
        $value = floatval($value);
        return max(1.0, min(3.0, $value));
    }
    
    /**
     * Sanitize size value
     */
    public function sanitize_size($value) {
        $value = intval($value);
        return max(50, min(500, $value));
    }
    
    /**
     * Get current settings as array
     */
    public static function get_settings() {
        return [
            'mode' => get_option('ds_spotlight_default_mode', 'spotlight'),
            'fuzzy_brightness' => floatval(get_option('ds_spotlight_fuzzy_brightness', 1.8)),
            'fuzzy_size' => intval(get_option('ds_spotlight_fuzzy_size', 150))
        ];
    }
}

// Initialize settings
new DS_Spotlight_Settings();
