<?php
// includes/class-ovp-access.php
// Access Control System for Opera Video Plugin

class OVP_Access_Control {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_access_meta_box']);
        add_action('save_post_video', [$this, 'save_access_meta']);
        add_action('save_post_production', [$this, 'save_access_meta']);
        add_filter('the_content', [$this, 'maybe_restrict_content'], 5);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    
        // Admin columns
        add_filter('manage_video_posts_columns', [$this, 'add_access_column']);
        add_action('manage_video_posts_custom_column', [$this, 'render_access_column'], 10, 2);
        add_filter('manage_edit-video_sortable_columns', [$this, 'make_access_column_sortable']);
        
        // Admin filtering
        add_action('restrict_manage_posts', [$this, 'add_access_filter_dropdown']);
        add_filter('parse_query', [$this, 'filter_videos_by_access']);
    }
    
    /**
     * Add access control meta box to productions only (videos use the editor)
     */
    public function add_access_meta_box() {
        add_meta_box(
            'ovp_access_control',
            'Access Control',
            [$this, 'render_access_meta_box'],
            ['production'],
            'side',
            'high'
        );
    }
    
    /**
     * Render the access control meta box
     * Updated with PUBLIC, FREE, PAID options
     */
    public function render_access_meta_box($post) {
        wp_nonce_field('ovp_access_meta', 'ovp_access_nonce');
        
        $access_level = get_post_meta($post->ID, '_ovp_access_level', true) ?: 'free';
        $membership_levels = get_post_meta($post->ID, '_ovp_membership_levels', true) ?: [];
        $preview_enabled = get_post_meta($post->ID, '_ovp_preview_enabled', true);
        $preview_duration = get_post_meta($post->ID, '_ovp_preview_duration', true) ?: 60;
        
        ?>
        <table class="form-table">
            <tr>
                <th><label for="ovp_access_level">Access Level:</label></th>
                <td>
                    <select name="ovp_access_level" id="ovp_access_level">
                        <option value="public" <?php selected($access_level, 'public'); ?>>Public (Everyone)</option>
                        <option value="free" <?php selected($access_level, 'free'); ?>>Free (Logged In)</option>
                        <option value="paid" <?php selected($access_level, 'paid'); ?>>Paid Members</option>
                        <!-- Premium/Admin hidden for POC but still functional if set -->
                        <?php if (in_array($access_level, ['premium', 'admin'])): ?>
                            <option value="premium" <?php selected($access_level, 'premium'); ?>>Premium Members</option>
                            <option value="admin" <?php selected($access_level, 'admin'); ?>>Administrators Only</option>
                        <?php endif; ?>
                    </select>
                    <p class="description">
                        <strong>Public:</strong> Anyone can watch<br>
                        <strong>Free:</strong> Must be logged in<br>
                        <strong>Paid:</strong> Requires paid membership
                    </p>
                </td>
            </tr>
            
            <?php if ($this->is_memberpress_active()): ?>
            <tr>
                <th><label>MemberPress Levels:</label></th>
                <td>
                    <?php $this->render_memberpress_levels($membership_levels); ?>
                </td>
            </tr>
            <?php endif; ?>
            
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
                    <input type="number" name="ovp_preview_duration" id="ovp_preview_duration" value="<?php echo esc_attr($preview_duration); ?>" min="10" max="300">
                    <span class="description">seconds</span>
                </td>
            </tr>
        </table>
        
        <script>
        jQuery(document).ready(function($) {
            $('#ovp_preview_enabled').change(function() {
                $('#preview_duration_row').toggle(this.checked);
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render MemberPress membership levels if plugin is active
     */
    private function render_memberpress_levels($selected_levels) {
        if (!$this->is_memberpress_active()) {
            return;
        }
        
        $memberships = get_posts([
            'post_type' => 'memberpressproduct',
            'numberposts' => -1,
            'post_status' => 'publish'
        ]);
        
        if (empty($memberships)) {
            echo '<p>No membership levels found.</p>';
            return;
        }
        
        foreach ($memberships as $membership) {
            $checked = in_array($membership->ID, $selected_levels) ? 'checked' : '';
            echo '<label><input type="checkbox" name="ovp_membership_levels[]" value="' . $membership->ID . '" ' . $checked . '> ' . esc_html($membership->post_title) . '</label><br>';
        }
    }
    
    /**
     * Save access control metadata
     */
    public function save_access_meta($post_id) {
        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check if this is a revision
        if (wp_is_post_revision($post_id)) {
            return;
        }
        
        // Verify nonce
        if (!isset($_POST['ovp_access_nonce']) || !wp_verify_nonce($_POST['ovp_access_nonce'], 'ovp_access_meta')) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save access level - validate against allowed values
        if (isset($_POST['ovp_access_level'])) {
            $access_level = sanitize_text_field($_POST['ovp_access_level']);
            $allowed_levels = ['public', 'free', 'paid', 'premium', 'admin'];
            if (in_array($access_level, $allowed_levels)) {
                update_post_meta($post_id, '_ovp_access_level', $access_level);
            }
        }
        
        // Save membership levels
        $membership_levels = isset($_POST['ovp_membership_levels']) ? array_map('intval', $_POST['ovp_membership_levels']) : [];
        update_post_meta($post_id, '_ovp_membership_levels', $membership_levels);
        
        // Save preview settings
        update_post_meta($post_id, '_ovp_preview_enabled', isset($_POST['ovp_preview_enabled']) ? 1 : 0);
        
        if (isset($_POST['ovp_preview_duration'])) {
            update_post_meta($post_id, '_ovp_preview_duration', intval($_POST['ovp_preview_duration']));
        }
    }
    
    /**
     * Check if user has access to content
     * Updated with PUBLIC > FREE > PAID hierarchy
     */
    public function user_has_access($post_id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $access_level = get_post_meta($post_id, '_ovp_access_level', true) ?: 'free';
        
        // PUBLIC = everyone can access (no login required)
        if ($access_level === 'public') {
            return true;
        }
        
        // NOT LOGGED IN = no access to FREE or PAID content
        if (!$user_id) {
            return false;
        }
        
        // Administrators always have access
        if (user_can($user_id, 'manage_options')) {
            return true;
        }
        
        // FREE = any logged-in user has access
        if ($access_level === 'free') {
            return true;
        }
        
        // PAID = check membership status
        if ($access_level === 'paid') {
            // Check MemberPress if active
            if ($this->is_memberpress_active()) {
                return $this->check_memberpress_access($post_id, $user_id);
            }
            
            // TEST MODE: Check test flag
            if (class_exists('OVP_Test_Mode')) {
                return OVP_Test_Mode::user_has_paid_membership($user_id);
            }
            
            // Fallback: no access
            return false;
        }
        
        // Premium/Admin (kept for backward compatibility but not used in POC)
        if ($access_level === 'premium') {
            return user_can($user_id, 'edit_posts');
        }
        
        if ($access_level === 'admin') {
            return user_can($user_id, 'manage_options');
        }
        
        return false;
    }
    
    /**
     * Check MemberPress access
     */
    private function check_memberpress_access($post_id, $user_id) {
        $membership_levels = get_post_meta($post_id, '_ovp_membership_levels', true);
        
        if (empty($membership_levels)) {
            return true; // No specific membership required
        }
        
        foreach ($membership_levels as $level_id) {
            if (function_exists('mepr_user_has_access')) {
                if (mepr_user_has_access($level_id, $user_id)) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Maybe restrict content based on access control
     */
    public function maybe_restrict_content($content) {
        if (!is_singular(['video', 'production']) || !in_the_loop() || !is_main_query()) {
            return $content;
        }
        
        $post_id = get_the_ID();
        
        if ($this->user_has_access($post_id)) {
            return $content;
        }
        
        // User doesn't have access, show restricted content
        return $this->get_restricted_content($post_id, $content);
    }
    
    /**
     * Get restricted content message/preview
     */
    private function get_restricted_content($post_id, $original_content) {
        $access_level = get_post_meta($post_id, '_ovp_access_level', true);
        $preview_enabled = get_post_meta($post_id, '_ovp_preview_enabled', true);
        
        $restricted_html = '<div class="ovp-restricted-content">';
        
        // Preview functionality out of scope for POC
        // Show access message instead
        $restricted_html .= $this->get_access_message($access_level);
        
        $restricted_html .= '</div>';
        
        return $restricted_html;
    }
    
    /**
     * Get access restriction message
     * Updated for PUBLIC/FREE/PAID structure
     */
    private function get_access_message($access_level) {
        $is_logged_in = is_user_logged_in();
        
        if (!$is_logged_in) {
            // Not logged in - needs to create account
            return '
            <div class="ovp-access-message">
                <h3>Account Required</h3>
                <p>Create a free account to start watching opera performances.</p>
                <div class="ovp-access-buttons">
                    <a href="' . wp_login_url() . '" class="button ovp-login-btn">Sign In</a>
                    <a href="' . wp_registration_url() . '" class="button button-primary ovp-signup-btn">Create Free Account</a>
                </div>
            </div>';
        }
        
        // Logged in but needs paid membership
        if ($access_level === 'paid') {
            return '
            <div class="ovp-access-message">
                <h3>Paid Membership Required</h3>
                <p>This content is available to paid members only.</p>
                <div class="ovp-access-buttons">
                    <a href="https://dandysite.com/filmstudio/membership-page-placeholder/" class="button button-primary ovp-upgrade-btn">Upgrade to Paid</a>
                </div>
            </div>';
        }
        
        // Generic fallback
        return '
        <div class="ovp-access-message">
            <h3>Access Required</h3>
            <p>This content requires special access.</p>
        </div>';
    }
    
    /**
     * Check if MemberPress is active
     */
    private function is_memberpress_active() {
        return class_exists('MeprUtils');
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        if (is_singular(['video', 'production'])) {
            wp_enqueue_script('ovp-access', plugin_dir_url(dirname(__FILE__)) . 'assets/js/access.js', ['jquery'], '1.0', true);
        }
    }

    /**
     * Add access level column header
     */
    public function add_access_column($columns) {
        // Insert after title column
        $new_columns = [];
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            if ($key === 'title') {
                $new_columns['access_level'] = 'Access Level';
            }
        }
        return $new_columns;
    }

    /**
     * Render access level column content
     * Updated with PUBLIC badge
     */
    public function render_access_column($column, $post_id) {
        if ($column === 'access_level') {
            $access_level = get_post_meta($post_id, '_ovp_access_level', true) ?: 'free';
            
            $labels = [
                'public' => '<span style="background: #27ae60; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">PUBLIC</span>',
                'free' => '<span style="background: #3498db; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">FREE</span>',
                'paid' => '<span style="background: #f39c12; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">PAID</span>',
                'premium' => '<span style="background: #8e44ad; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">PREMIUM</span>',
                'admin' => '<span style="background: #e74c3c; color: white; padding: 4px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">ADMIN</span>',
            ];
            
            echo $labels[$access_level] ?? $labels['free'];
        }
    }

    /**
     * Make access level column sortable
     */
    public function make_access_column_sortable($columns) {
        $columns['access_level'] = 'access_level';
        return $columns;
    }

    /**
     * Add dropdown filter to admin Videos list
     * Updated with PUBLIC option
     */
    public function add_access_filter_dropdown() {
        global $typenow;
        
        if ($typenow === 'video') {
            $current_filter = isset($_GET['access_level_filter']) ? $_GET['access_level_filter'] : '';
            
            ?>
            <select name="access_level_filter">
                <option value="">All Access Levels</option>
                <option value="public" <?php selected($current_filter, 'public'); ?>>Public</option>
                <option value="free" <?php selected($current_filter, 'free'); ?>>Free</option>
                <option value="paid" <?php selected($current_filter, 'paid'); ?>>Paid</option>
                <option value="premium" <?php selected($current_filter, 'premium'); ?>>Premium</option>
                <option value="admin" <?php selected($current_filter, 'admin'); ?>>Admin Only</option>
            </select>
            <?php
        }
    }

    /**
     * Filter videos by selected access level
     */
    public function filter_videos_by_access($query) {
        global $pagenow, $typenow;
        
        if ($pagenow === 'edit.php' && $typenow === 'video' && isset($_GET['access_level_filter']) && $_GET['access_level_filter'] !== '') {
            $query->set('meta_key', '_ovp_access_level');
            $query->set('meta_value', sanitize_text_field($_GET['access_level_filter']));
        }
    }
}

// Initialize the access control
new OVP_Access_Control();

// Enhanced display videos on single production page
add_filter('the_content', function($content) {
    if (is_singular('production')) {
        $production_id = get_the_ID();
        $videos = get_posts([
            'post_type' => 'video',
            'meta_key' => '_ovp_production_id',
            'meta_value' => $production_id,
            'numberposts' => -1,
            'post_status' => 'publish'
        ]);

        if ($videos) {
            $access_control = new OVP_Access_Control();
            
            $content .= '<div class="ovp-production-videos">';
            $content .= '<h2>Videos in this Production</h2>';
            $content .= '<div class="ovp-video-grid">';
            
            foreach ($videos as $video) {
                $has_access = $access_control->user_has_access($video->ID);
                $access_level = get_post_meta($video->ID, '_ovp_access_level', true) ?: 'free';
                $thumbnail = get_post_meta($video->ID, '_ovp_video_thumbnail', true);
                $duration = get_post_meta($video->ID, '_ovp_video_duration', true);
                $categories = get_the_terms($video->ID, 'video_category');
                
                // Determine lock class - PUBLIC videos don't get locks
                $lock_class = 'ovp-lock-free'; // Default
                if ($access_level === 'paid') {
                    $lock_class = is_user_logged_in() ? 'ovp-lock-paid' : 'ovp-lock-free';
                }
                
                $content .= '<div class="ovp-video-card ' . ($has_access ? 'accessible' : 'restricted') . '">';
                
                // Thumbnail
                if ($thumbnail) {
                    $content .= '<div class="ovp-video-thumbnail">';
                    $content .= '<img src="' . esc_url($thumbnail) . '" alt="' . esc_attr($video->post_title) . '">';
                    // Only show lock if not PUBLIC and no access
                    if (!$has_access && $access_level !== 'public') {
                        $content .= '<div class="ovp-access-overlay ' . $lock_class . '"><span class="ovp-lock-icon">ðŸ”’</span></div>';
                    }
                    if ($duration) {
                        $content .= '<div class="ovp-duration">' . gmdate('i:s', $duration) . '</div>';
                    }
                    $content .= '</div>';
                } else {
                    // Fallback thumbnail if no Vimeo thumbnail
                    $content .= '<div class="ovp-video-thumbnail ovp-no-thumbnail">';
                    $content .= '<div class="ovp-placeholder-thumbnail">';
                    $content .= '<span class="ovp-video-icon">ðŸ“¹</span>';
                    if (!$has_access && $access_level !== 'public') {
                        $content .= '<div class="ovp-access-overlay ' . $lock_class . '"><span class="ovp-lock-icon">ðŸ”’</span></div>';
                    }
                    $content .= '</div></div>';
                }
                
                // Video info
                $content .= '<div class="ovp-video-info">';
                $content .= '<h3><a href="' . get_permalink($video->ID) . '">' . esc_html($video->post_title) . '</a></h3>';
                
                // Categories
                if ($categories && !is_wp_error($categories)) {
                    $content .= '<div class="ovp-video-categories">';
                    foreach ($categories as $category) {
                        $content .= '<span class="ovp-category-tag">' . esc_html($category->name) . '</span>';
                    }
                    $content .= '</div>';
                }
                
                // Excerpt
                if ($video->post_excerpt) {
                    $content .= '<p class="ovp-video-excerpt">' . esc_html($video->post_excerpt) . '</p>';
                }
                
                // Access status
                $content .= '<div class="ovp-access-status">';
                if ($has_access) {
                    $content .= '<span class="ovp-access-granted">Watch Now</span>';
                } else {
                    $access_labels = [
                        'free' => 'Login Required',
                        'paid' => 'Members Only',
                        'premium' => 'Premium Members',
                        'admin' => 'Restricted Access'
                    ];
                    $label = $access_labels[$access_level] ?? 'Restricted';
                    $content .= '<span class="ovp-access-required">' . $label . '</span>';
                }
                $content .= '</div>';
                
                $content .= '</div>'; // .ovp-video-info
                $content .= '</div>'; // .ovp-video-card
            }
            
            $content .= '</div>'; // .ovp-video-grid
            $content .= '</div>'; // .ovp-production-videos
        }
    }
    return $content;
}, 15);
