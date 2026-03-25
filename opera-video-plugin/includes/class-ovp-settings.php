<?php
// includes/class-ovp-settings.php
// Plugin Settings and Configuration

class OVP_Settings {
    
    private $option_group = 'ovp_settings';
    private $option_name = 'ovp_options';
    
    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'settings_init']);
        add_action('wp_ajax_ovp_test_vimeo_connection', [$this, 'test_vimeo_connection']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_settings_assets']);
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=video',
            'Opera Video Settings',
            'Settings',
            'manage_options',
            'ovp-settings',
            [$this, 'settings_page']
        );
    }
    
    public function settings_init() {
        register_setting($this->option_group, $this->option_name, [$this, 'sanitize_options']);
        
        // General Settings Section
        add_settings_section(
            'ovp_general_section',
            'General Settings',
            [$this, 'general_section_callback'],
            'ovp-settings'
        );


        
        // Vimeo Settings Section
        add_settings_section(
            'ovp_vimeo_section',
            'Vimeo Integration',
            [$this, 'vimeo_section_callback'],
            'ovp-settings'
        );
        
        // Access Control Section
        add_settings_section(
            'ovp_access_section',
            'Access Control',
            [$this, 'access_section_callback'],
            'ovp-settings'
        );
        
        // Site Sponsor Section
        add_settings_section(
            'ovp_sponsor_section',
            'Site Sponsor',
            [$this, 'site_sponsor_section_callback'],
            'ovp-settings'
        );
        
        // Add fields
        $this->add_settings_fields();
    }
    
    private function add_settings_fields() {
        $fields = [
            // General Settings
            'membership_test_mode' => [
                'title' => 'Test Mode',
                'callback' => 'checkbox_field',
                'section' => 'ovp_general_section',
                'args' => [
                    'label' => 'Enable test mode (bypass membership restrictions)',
                    'description' => 'When enabled, all content will be accessible regardless of membership status.'
                ]
            ],
            'default_video_player_width' => [
                'title' => 'Default Player Width',
                'callback' => 'text_field',
                'section' => 'ovp_general_section',
                'args' => [
                    'placeholder' => '100%',
                    'description' => 'Default width for video players (e.g., 100%, 800px)'
                ]
            ],
            'default_video_player_height' => [
                'title' => 'Default Player Height',
                'callback' => 'text_field',
                'section' => 'ovp_general_section',
                'args' => [
                    'placeholder' => '480',
                    'description' => 'Default height for video players in pixels'
                ]
            ],
                'production_label_singular' => [
                'title' => 'Production Label (Singular)',
                'callback' => 'text_field',
                'section' => 'ovp_general_section',
                'args' => [
                    'placeholder' => 'Production',
                    'description' => 'Customize the singular label for productions (e.g., "Show", "Performance", "Film")'
                ]
            ],
            'production_label_plural' => [
                'title' => 'Production Label (Plural)',
                'callback' => 'text_field',
                'section' => 'ovp_general_section',
                'args' => [
                    'placeholder' => 'Productions',
                    'description' => 'Customize the plural label for productions (e.g., "Shows", "Performances", "Films")'
                ]
                ],
            
            // Vimeo Settings
            'vimeo_api_token' => [
                'title' => 'Vimeo API Token',
                'callback' => 'text_field',
                'section' => 'ovp_vimeo_section',
                'args' => [
                    'type' => 'password',
                    'description' => 'Your Vimeo API access token for advanced features'
                ]
            ],
            'auto_fetch_oembed' => [
                'title' => 'Auto-fetch oEmbed',
                'callback' => 'checkbox_field',
                'section' => 'ovp_vimeo_section',
                'args' => [
                    'label' => 'Automatically fetch oEmbed data when Vimeo URL is saved',
                    'description' => 'Recommended for better video display'
                ]
            ],
            
            // Access Control
            'default_access_level' => [
                'title' => 'Default Access Level',
                'callback' => 'select_field',
                'section' => 'ovp_access_section',
                'args' => [
                    'options' => [
                        'public' => 'Public (Everyone)',
                        'free' => 'Free (Logged In)',
                        'paid' => 'Paid Members',
                        'premium' => 'Premium Members',
                        'admin' => 'Administrators Only'
                    ],
                    'description' => 'Default access level for new videos'
                ]
            ],
            'preview_duration' => [
                'title' => 'Default Preview Duration',
                'callback' => 'number_field',
                'section' => 'ovp_access_section',
                'args' => [
                    'min' => 10,
                    'max' => 300,
                    'placeholder' => '60',
                    'description' => 'Default preview duration in seconds'
                ]
            ],
            
            // Site Sponsor Settings
            'sponsor_name' => [
                'title' => 'Sponsor Name',
                'callback' => 'text_field',
                'section' => 'ovp_sponsor_section',
                'args' => [
                    'description' => 'The name of the sponsor (for alt text and accessibility)'
                ]
            ],
            'sponsor_link' => [
                'title' => 'Sponsor Link',
                'callback' => 'url_field',
                'section' => 'ovp_sponsor_section',
                'args' => [
                    'description' => 'URL where clicking the logo should go',
                    'placeholder' => 'https://'
                ]
            ],
            'sponsor_logo_id' => [
                'title' => 'Sponsor Logo',
                'callback' => 'image_field',
                'section' => 'ovp_sponsor_section',
                'args' => [
                    'description' => 'Recommended: PNG or SVG with transparent background, at least 200px wide'
                ]
            ],
        ];
        
        foreach ($fields as $field_id => $field) {
            add_settings_field(
                $field_id,
                $field['title'],
                [$this, $field['callback']],
                'ovp-settings',
                $field['section'],
                array_merge(['field_id' => $field_id], $field['args'])
            );
        }
    }
    
    public function general_section_callback() {
        echo '<p>Configure general plugin settings.</p>';
    }
    
    public function vimeo_section_callback() {
        echo '<p>Configure Vimeo integration settings.</p>';
        echo '<p><strong>Note:</strong> API token is optional but enables advanced features like automatic metadata fetching.</p>';
    }
    
    public function access_section_callback() {
        echo '<p>Configure default access control settings.</p>';
    }

    public function site_sponsor_section_callback() {
        echo '<p>Configure the site-wide sponsor that appears on the homepage.</p>';
    }
    
    // Field Callbacks
    public function checkbox_field($args) {
        $options = get_option($this->option_name, []);
        $value = isset($options[$args['field_id']]) ? $options[$args['field_id']] : false;
        
        echo '<label>';
        echo '<input type="checkbox" name="' . $this->option_name . '[' . $args['field_id'] . ']" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . esc_html($args['label']);
        echo '</label>';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function text_field($args) {
        $options = get_option($this->option_name, []);
        $value = isset($options[$args['field_id']]) ? $options[$args['field_id']] : '';
        $type = isset($args['type']) ? $args['type'] : 'text';
        $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';
        
        echo '<input type="' . esc_attr($type) . '" name="' . $this->option_name . '[' . $args['field_id'] . ']" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" class="regular-text">';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
        
        // Add test button for Vimeo API token
        if ($args['field_id'] === 'vimeo_api_token') {
            echo '<button type="button" id="test-vimeo-connection" class="button button-secondary" style="margin-left: 10px;">Test Connection</button>';
            echo '<div id="vimeo-test-result"></div>';
        }
    }
    
    public function url_field($args) {
        $options = get_option($this->option_name, []);
        $value = isset($options[$args['field_id']]) ? $options[$args['field_id']] : '';
        $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';
        
        echo '<input type="url" name="' . $this->option_name . '[' . $args['field_id'] . ']" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" class="regular-text">';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function number_field($args) {
        $options = get_option($this->option_name, []);
        $value = isset($options[$args['field_id']]) ? $options[$args['field_id']] : '';
        $min = isset($args['min']) ? $args['min'] : '';
        $max = isset($args['max']) ? $args['max'] : '';
        $placeholder = isset($args['placeholder']) ? $args['placeholder'] : '';
        
        echo '<input type="number" name="' . $this->option_name . '[' . $args['field_id'] . ']" value="' . esc_attr($value) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" placeholder="' . esc_attr($placeholder) . '" class="small-text">';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function select_field($args) {
        $options = get_option($this->option_name, []);
        $value = isset($options[$args['field_id']]) ? $options[$args['field_id']] : '';
        
        echo '<select name="' . $this->option_name . '[' . $args['field_id'] . ']">';
        foreach ($args['options'] as $option_value => $option_label) {
            echo '<option value="' . esc_attr($option_value) . '" ' . selected($value, $option_value, false) . '>';
            echo esc_html($option_label);
            echo '</option>';
        }
        echo '</select>';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }
    
    public function image_field($args) {
        $options = get_option($this->option_name, []);
        $image_id = isset($options[$args['field_id']]) ? $options[$args['field_id']] : '';
        $image_url = '';
        
        if ($image_id) {
            $image_url = wp_get_attachment_image_url($image_id, 'medium');
        }
        
        ?>
        <div class="ovp-image-upload">
            <input type="hidden" 
                   id="<?php echo esc_attr($args['field_id']); ?>" 
                   name="<?php echo esc_attr($this->option_name); ?>[<?php echo esc_attr($args['field_id']); ?>]" 
                   value="<?php echo esc_attr($image_id); ?>">
            
            <div id="<?php echo esc_attr($args['field_id']); ?>_preview" style="margin-bottom: 10px;">
                <?php if ($image_url): ?>
                    <img src="<?php echo esc_url($image_url); ?>" 
                         style="max-width: 300px; height: auto; display: block; margin-bottom: 10px;">
                <?php endif; ?>
            </div>
            
            <button type="button" class="button ovp-upload-image" data-field="<?php echo esc_attr($args['field_id']); ?>">
                <?php echo $image_id ? 'Change Image' : 'Upload Image'; ?>
            </button>
            
            <?php if ($image_id): ?>
                <button type="button" class="button ovp-remove-image" data-field="<?php echo esc_attr($args['field_id']); ?>">Remove Image</button>
            <?php endif; ?>
            
            <?php if (isset($args['description'])): ?>
                <p class="description"><?php echo esc_html($args['description']); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }
    
    public function sanitize_options($input) {
        $sanitized = [];
        
        // Define sanitization rules
        $sanitization_rules = [
            'membership_test_mode' => 'boolean',
            'default_video_player_width' => 'text',
            'default_video_player_height' => 'number',
            'vimeo_api_token' => 'text',
            'auto_fetch_oembed' => 'boolean',
            'default_access_level' => 'text',
            'preview_duration' => 'number',
            'sponsor_name' => 'text',
            'sponsor_link' => 'url',
            'sponsor_logo_id' => 'number',  
            'production_label_singular' => 'text', 
            'production_label_plural' => 'text'    
        ];
        
        foreach ($sanitization_rules as $field => $type) {
            if (!isset($input[$field])) {
                continue;
            }
            
            switch ($type) {
                case 'boolean':
                    $sanitized[$field] = !empty($input[$field]);
                    break;
                case 'number':
                    $sanitized[$field] = intval($input[$field]);
                    break;
                case 'url':
                    $sanitized[$field] = esc_url_raw($input[$field]);
                    break;
                case 'text':
                default:
                    $sanitized[$field] = sanitize_text_field($input[$field]);
                    break;
            }
        }
        // Check if production labels changed to flush rewrite rules
        $old_options = get_option('ovp_options', []);
        $old_singular = isset($old_options['production_label_singular']) ? $old_options['production_label_singular'] : '';
        $old_plural = isset($old_options['production_label_plural']) ? $old_options['production_label_plural'] : '';
        $new_singular = isset($sanitized['production_label_singular']) ? $sanitized['production_label_singular'] : '';
        $new_plural = isset($sanitized['production_label_plural']) ? $sanitized['production_label_plural'] : '';
        
        if ($old_singular !== $new_singular || $old_plural !== $new_plural) {
            flush_rewrite_rules();
        }
        return $sanitized;
    }
    
    /**
     * Enqueue media uploader and custom scripts
     */
    public function enqueue_settings_assets($hook) {
        if ($hook !== 'video_page_ovp-settings') {
            return;
        }
        wp_enqueue_media();
    }
    
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>Opera Video Plugin Settings</h1>
            
            <div class="ovp-settings-header">
                <p>Configure your Opera Video Plugin settings below.</p>
            </div>
            
            <form method="post" action="options.php">
                <?php
                settings_fields($this->option_group);
                do_settings_sections('ovp-settings');
                submit_button();
                ?>
            </form>
            
            <div class="ovp-settings-info">
                <h3>Plugin Information</h3>
                <table class="form-table">
                    <tr>
                        <th>Plugin Version:</th>
                        <td><?php echo defined('OVP_VERSION') ? OVP_VERSION : '0.2'; ?></td>
                    </tr>
                    <tr>
                        <th>WordPress Version:</th>
                        <td><?php echo get_bloginfo('version'); ?></td>
                    </tr>
                    <tr>
                        <th>PHP Version:</th>
                        <td><?php echo PHP_VERSION; ?></td>
                    </tr>
                    <tr>
                        <th>MemberPress Status:</th>
                        <td><?php echo class_exists('MeprUtils') ? '<span style="color: green;">Active</span>' : '<span style="color: red;">Not Active</span>'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // Vimeo connection test
            $('#test-vimeo-connection').on('click', function() {
                var $button = $(this);
                var $result = $('#vimeo-test-result');
                var token = $('input[name="ovp_options[vimeo_api_token]"]').val();
                
                if (!token) {
                    $result.html('<p style="color: red;">Please enter a Vimeo API token first.</p>');
                    return;
                }
                
                $button.prop('disabled', true).text('Testing...');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ovp_test_vimeo_connection',
                        token: token,
                        nonce: '<?php echo wp_create_nonce('ovp_test_vimeo'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html('<p style="color: green;">✓ Connection successful!</p>');
                        } else {
                            $result.html('<p style="color: red;">✗ Connection failed: ' + response.data + '</p>');
                        }
                    },
                    error: function() {
                        $result.html('<p style="color: red;">✗ Request failed</p>');
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('Test Connection');
                    }
                });
            });
            
            // Media uploader for images
            var mediaUploaders = {};
            
            $(document).on('click', '.ovp-upload-image', function(e) {
                e.preventDefault();
                
                var button = $(this);
                var fieldId = button.data('field');
                var field = $('#' + fieldId);
                var preview = $('#' + fieldId + '_preview');
                
                if (mediaUploaders[fieldId]) {
                    mediaUploaders[fieldId].open();
                    return;
                }
                
                mediaUploaders[fieldId] = wp.media({
                    title: 'Select Image',
                    button: { text: 'Use this image' },
                    multiple: false,
                    library: { type: 'image' }
                });
                
                mediaUploaders[fieldId].on('select', function() {
                    var attachment = mediaUploaders[fieldId].state().get('selection').first().toJSON();
                    field.val(attachment.id);
                    preview.html('<img src="' + attachment.url + '" style="max-width: 300px; height: auto; display: block; margin-bottom: 10px;">');
                    button.text('Change Image');
                    
                    if (button.siblings('.ovp-remove-image').length === 0) {
                        button.after('<button type="button" class="button ovp-remove-image" data-field="' + fieldId + '">Remove Image</button>');
                    }
                });
                
                mediaUploaders[fieldId].open();
            });
            
            $(document).on('click', '.ovp-remove-image', function(e) {
                e.preventDefault();
                
                var button = $(this);
                var fieldId = button.data('field');
                var field = $('#' + fieldId);
                var preview = $('#' + fieldId + '_preview');
                var uploadButton = button.siblings('.ovp-upload-image');
                
                field.val('');
                preview.html('');
                uploadButton.text('Upload Image');
                button.remove();
            });
        });
        </script>
        <?php
    }
    
    public function test_vimeo_connection() {
        if (!wp_verify_nonce($_POST['nonce'], 'ovp_test_vimeo')) {
            wp_die('Security check failed');
        }
        
        $token = sanitize_text_field($_POST['token']);
        
        $response = wp_remote_get('https://api.vimeo.com/me', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200) {
            wp_send_json_success('API connection successful');
        } else {
            wp_send_json_error('API returned status code: ' . $status_code);
        }
    }
    
    // Helper method to get option values
    public static function get_option($key, $default = null) {
        $options = get_option('ovp_options', []);
        return isset($options[$key]) ? $options[$key] : $default;
    }
}

new OVP_Settings();

/**
 * Helper function to get site sponsor data
 */
function ovp_get_site_sponsor() {
    $options = get_option('ovp_options', []);
    
    if (empty($options['sponsor_logo_id'])) {
        return null;
    }
    
    return [
        'name' => isset($options['sponsor_name']) ? $options['sponsor_name'] : 'Sponsor',
        'link' => isset($options['sponsor_link']) ? $options['sponsor_link'] : '',
        'logo_url' => wp_get_attachment_image_url($options['sponsor_logo_id'], 'medium'),
        'logo_id' => $options['sponsor_logo_id']
    ];
}

/**
 * Display site sponsor
 * Add this wherever you want the sponsor to appear in your templates
 */
function ovp_display_site_sponsor() {
    $sponsor = ovp_get_site_sponsor();
    
    if (!$sponsor) {
        return;
    }
    
    ?>
    <div class="ovp-site-sponsor">
        <?php if ($sponsor['link']): ?>
            <a href="<?php echo esc_url($sponsor['link']); ?>" 
               target="_blank" 
               rel="noopener noreferrer" 
               class="ovp-sponsor-link">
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
    <?php
}
