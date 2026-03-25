<?php

class OVP_Custom_Editor {
    
   public function __construct() {
    //add_action('add_meta_boxes', [$this, 'remove_default_editor'], 0);
    add_action('add_meta_boxes', [$this, 'add_custom_video_editor']);
    add_action('admin_enqueue_scripts', [$this, 'enqueue_editor_styles']);
    add_action('save_post', [$this, 'save_custom_editor_data']);
    add_action('wp_ajax_ovp_fetch_video_data', [$this, 'ajax_fetch_video_data']);
}

 /**
 * AJAX handler for fetching video data from editor
 */
public function ajax_fetch_video_data() {
   // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'ovp_admin_nonce')) {
        wp_send_json_error('Security check failed');
    }
    
    // Check permissions
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    $vimeo_url = esc_url_raw($_POST['vimeo_url'] ?? '');
    $post_id = intval($_POST['post_id'] ?? 0);
    
    if (empty($vimeo_url)) {
        wp_send_json_error('No Vimeo URL provided');
    }
    
    // Use the centralized utility
    $video_data = OVP_Vimeo_Utility::fetch_metadata($vimeo_url);
    
    if (!$video_data) {
        wp_send_json_error('Could not fetch video data. Check the URL and API token.');
    }

    // SAVE THE DATA TO DATABASE
    update_post_meta($post_id, '_ovp_vimeo_video_type', $video_data['type']);
    update_post_meta($post_id, '_ovp_oembed_html', $video_data['embed_code']);
    update_post_meta($post_id, '_ovp_vimeo_player_url', $video_data['player_url']);

    // Return data in format expected by the editor
    wp_send_json_success([
        'title' => $video_data['title'],
        'description' => $video_data['description'],
        'thumbnail_url' => $video_data['thumbnail_url'],
        'duration' => $video_data['duration'],
        'video_type' => $video_data['type'],
        'embed_code' => $video_data['embed_code'],
        'player_url' => $video_data['player_url']
    ]);
}
   

    /**
     * Add custom video editor meta box
     */
    public function add_custom_video_editor() {
        add_meta_box(
            'ovp_video_main_editor',
            'Video Details',
            [$this, 'render_video_editor'],
            'video',
            'normal',
            'high'
        );
    }
    
    /**
     * Render the custom video editor
     * Updated with PUBLIC/FREE/PAID options
     */
    public function render_video_editor($post) {
        wp_nonce_field('ovp_video_editor', 'ovp_video_editor_nonce');
        
        // Get all video metadata
        $vimeo_url = get_post_meta($post->ID, '_ovp_vimeo_url', true);
        $vimeo_id = get_post_meta($post->ID, '_ovp_vimeo_id', true);
        $video_thumbnail = get_post_meta($post->ID, '_ovp_video_thumbnail', true);
        $video_duration = get_post_meta($post->ID, '_ovp_video_duration', true);
        $access_level = get_post_meta($post->ID, '_ovp_access_level', true) ?: 'free';
        $production_id = get_post_meta($post->ID, '_ovp_production_id', true);
        $preview_enabled = get_post_meta($post->ID, '_ovp_preview_enabled', true);
        $preview_duration = get_post_meta($post->ID, '_ovp_preview_duration', true) ?: 60;
        $auto_fetched = get_post_meta($post->ID, '_ovp_auto_fetched', true);
        
        // Get categories
        $categories = get_the_terms($post->ID, 'video_category');
        $selected_categories = $categories ? array_column($categories, 'term_id') : [];
        
        // Get all productions for dropdown
        $productions = get_posts(['post_type' => 'production', 'numberposts' => -1, 'post_status' => 'publish']);
        
        // Get all video categories
        $all_categories = get_terms(['taxonomy' => 'video_category', 'hide_empty' => false]);
        ?>
        
        <div class="ovp-video-editor">
            <div class="ovp-editor-grid">
                
                <!-- Left Column: Video Preview & Core Info -->
                <div class="ovp-editor-main">
                    
                    <!-- Video Preview Section -->
                    <div class="ovp-section ovp-video-preview">
                        <h3>Video Preview</h3>
                        <?php if ($video_thumbnail): ?>
                            <div class="ovp-thumbnail-preview">
                                <img src="<?php echo esc_url($video_thumbnail); ?>" alt="Video thumbnail" style="max-width: 100%; height: auto; border-radius: 4px;">
                                <?php if ($video_duration): ?>
                                    <div class="ovp-duration-overlay"><?php echo gmdate('i:s', $video_duration); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="ovp-no-thumbnail">
                                <div class="ovp-placeholder-icon">📹</div>
                                <p>No thumbnail available</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($auto_fetched): ?>
                            <p class="ovp-auto-fetched-notice">
                                <span class="dashicons dashicons-download"></span>
                                Metadata auto-fetched from Vimeo
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Vimeo Details Section -->
                    <div class="ovp-section ovp-vimeo-details">
                        <h3>Vimeo Details</h3>
                        <table class="form-table">
                            <tr>
                                <th><label for="ovp_vimeo_url">Vimeo URL:</label></th>
                                <td>
                                    <input type="url" id="ovp_vimeo_url" name="ovp_vimeo_url" value="<?php echo esc_attr($vimeo_url); ?>" class="large-text">
                                    <button type="button" id="ovp_fetch_oembed" class="button">Fetch Video Data</button>
                                    <p class="description">Full Vimeo video URL</p>
                                </td>
                            </tr>
                            <?php if ($vimeo_id): ?>
                            <tr>
                                <th>Video ID:</th>
                                <td><code><?php echo esc_html($vimeo_id); ?></code></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th><label for="ovp_video_thumbnail">Thumbnail URL:</label></th>
                                <td>
                                    <input type="url" id="ovp_video_thumbnail" name="ovp_video_thumbnail" value="<?php echo esc_attr($video_thumbnail); ?>" class="large-text">
                                    <p class="description">Direct URL to video thumbnail image</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="ovp_carousel_image">Hero Carousel Image:</label></th>
                                <td>
                                    <input type="url" id="ovp_carousel_image" name="ovp_carousel_image" value="<?php echo esc_attr(get_post_meta($post->ID, '_ovp_carousel_image', true)); ?>" class="large-text">
                                    <p class="description">Full-width image for hero carousel (if video is in "Featured" category)</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="ovp_video_duration">Duration:</label></th>
                                <td>
                                    <input type="number" id="ovp_video_duration" name="ovp_video_duration" value="<?php echo esc_attr($video_duration); ?>" min="0" class="small-text">
                                    <span>seconds</span>
                                    <?php if ($video_duration): ?>
                                        <span class="description">(<?php echo gmdate('H:i:s', $video_duration); ?>)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Optional Description -->
                    <div class="ovp-section ovp-description">
                        <h3>Description <span class="description">(Optional)</span></h3>
                        <?php
                        wp_editor(
                            $post->post_content,
                            'content',
                            [
                                'textarea_name' => 'content',
                                'textarea_rows' => 8,
                                'media_buttons' => false,
                                'tinymce' => [
                                    'toolbar1' => 'bold,italic,link,unlink,bullist,numlist',
                                    'toolbar2' => '',
                                ],
                                'quicktags' => false
                            ]
                        );
                        ?>
                        <p class="description">Optional description or notes about this video</p>
                    </div>
                </div>
                
                <!-- Right Column: Metadata & Settings -->
                <div class="ovp-editor-sidebar">
                    
                    <!-- Production Assignment -->
                    <div class="ovp-section ovp-production">
                        <h3>Production</h3>
                        <select name="ovp_production_id" id="ovp_production_id" class="widefat">
                            <option value="">-- No Production --</option>
                            <?php foreach ($productions as $production): ?>
                                <option value="<?php echo $production->ID; ?>" <?php selected($production_id, $production->ID); ?>>
                                    <?php echo esc_html($production->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Categories -->
                    <div class="ovp-section ovp-categories">
                        <h3>Categories</h3>
                        <div class="ovp-category-list">
                            <?php foreach ($all_categories as $category): ?>
                                <label class="ovp-category-item">
                                    <input type="checkbox" name="ovp_categories[]" value="<?php echo $category->term_id; ?>" <?php checked(in_array($category->term_id, $selected_categories)); ?>>
                                    <?php echo esc_html($category->name); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Access Control -->
                    <div class="ovp-section ovp-access">
                        <h3>Access Control</h3>
                        <table class="form-table">
                            <tr>
                                <th><label for="ovp_access_level">Access Level:</label></th>
                                <td>
                                    <select name="ovp_access_level" id="ovp_access_level" class="widefat">
                                        <option value="public" <?php selected($access_level, 'public'); ?>>Public (Everyone)</option>
                                        <option value="free" <?php selected($access_level, 'free'); ?>>Free (Logged In)</option>
                                        <option value="paid" <?php selected($access_level, 'paid'); ?>>Paid Members</option>
                                        <?php if (in_array($access_level, ['premium', 'admin'])): ?>
                                        <option value="premium" <?php selected($access_level, 'premium'); ?>>Premium Members</option>
                                        <option value="admin" <?php selected($access_level, 'admin'); ?>>Admin Only</option>
                                        <?php endif; ?>
                                    </select>
                                    <p class="description" style="margin-top: 8px; font-size: 12px;">
                                        <strong>Public:</strong> Anyone can watch<br>
                                        <strong>Free:</strong> Must be logged in<br>
                                        <strong>Paid:</strong> Requires paid membership
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="ovp_preview_enabled">Enable Preview:</label></th>
                                <td>
                                    <input type="checkbox" name="ovp_preview_enabled" id="ovp_preview_enabled" value="1" <?php checked($preview_enabled); ?>>
                                    <span class="description">Allow preview for non-members (Out of scope for POC)</span>
                                </td>
                            </tr>
                            <tr id="preview_duration_row" style="<?php echo $preview_enabled ? '' : 'display:none;'; ?>">
                                <th><label for="ovp_preview_duration">Preview Duration:</label></th>
                                <td>
                                    <input type="number" name="ovp_preview_duration" id="ovp_preview_duration" value="<?php echo esc_attr($preview_duration); ?>" min="10" max="300" class="small-text">
                                    <span>seconds</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="ovp-section ovp-actions">
                        <h3>Quick Actions</h3>
                        <p>
                            <button type="button" class="button button-secondary ovp-preview-video" data-video-id="<?php echo esc_attr($vimeo_id); ?>">
                                Preview Video
                            </button>
                        </p>
                        <p>
                            <button type="button" class="button button-secondary ovp-copy-shortcode" data-shortcode="[ovp_video id=&quot;<?php echo $post->ID; ?>&quot;]">
                                Copy Shortcode
                            </button>
                        </p>
                    </div>
                    
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            // Preview toggle
            $('#ovp_preview_enabled').change(function() {
                $('#preview_duration_row').toggle(this.checked);
            });
            
            // Copy shortcode
            $('.ovp-copy-shortcode').on('click', function() {
                var shortcode = $(this).data('shortcode');
                navigator.clipboard.writeText(shortcode).then(function() {
                    alert('Shortcode copied to clipboard!');
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Enqueue editor styles
     */
    public function enqueue_editor_styles($hook) {
        if (($hook === 'post.php' || $hook === 'post-new.php') && get_post_type() === 'video') {
            wp_enqueue_style('ovp-editor', plugin_dir_url(dirname(__FILE__)) . 'assets/css/editor.css', [], '1.0');
        }
    }

    /**
     * Save custom editor data
     */
    public function save_custom_editor_data($post_id) {
        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check if this is a revision
        if (wp_is_post_revision($post_id)) {
            return;
        }
        
        // Only run for video post type
        if (get_post_type($post_id) !== 'video') {
            return;
        }
        
        // Verify nonce
        if (!isset($_POST['ovp_video_editor_nonce']) || !wp_verify_nonce($_POST['ovp_video_editor_nonce'], 'ovp_video_editor')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save all the custom fields
        $fields_to_save = [
            'ovp_vimeo_url' => '_ovp_vimeo_url',
            'ovp_video_thumbnail' => '_ovp_video_thumbnail', 
            'ovp_carousel_image' => '_ovp_carousel_image',
            'ovp_video_duration' => '_ovp_video_duration',
            'ovp_production_id' => '_ovp_production_id',
            'ovp_access_level' => '_ovp_access_level',
            'ovp_preview_enabled' => '_ovp_preview_enabled',
            'ovp_preview_duration' => '_ovp_preview_duration'
        ];

        foreach ($fields_to_save as $field_name => $meta_key) {
            if (isset($_POST[$field_name])) {
                $value = sanitize_text_field($_POST[$field_name]);
                
                // Validate access level
                if ($field_name === 'ovp_access_level') {
                    $allowed_levels = ['public', 'free', 'paid', 'premium', 'admin'];
                    if (!in_array($value, $allowed_levels)) {
                        $value = 'free'; // Default fallback
                    }
                }
                
                update_post_meta($post_id, $meta_key, $value);
            }
        }

        // Handle categories
        if (isset($_POST['ovp_categories'])) {
            $category_ids = array_map('intval', $_POST['ovp_categories']);
            wp_set_post_terms($post_id, $category_ids, 'video_category');
        } else {
            wp_set_post_terms($post_id, [], 'video_category');
        }
    }
}

// Initialize the custom editor
new OVP_Custom_Editor();
