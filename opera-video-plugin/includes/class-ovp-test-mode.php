<?php
// includes/class-ovp-test-mode.php
// Test Mode for Opera Video Plugin - Membership Testing Without Plugin

class OVP_Test_Mode {
    
    public function __construct() {
        // User profile fields
        add_action('show_user_profile', [$this, 'render_test_membership_field']);
        add_action('edit_user_profile', [$this, 'render_test_membership_field']);
        add_action('personal_options_update', [$this, 'save_test_membership_field']);
        add_action('edit_user_profile_update', [$this, 'save_test_membership_field']);
        
        // Admin notices
        add_action('admin_notices', [$this, 'test_mode_notice']);
    }
    
    /**
     * Render test membership field on user profile
     */
    public function render_test_membership_field($user) {
        // Only admins can modify membership status
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $is_paid = get_user_meta($user->ID, '_has_paid_membership', true);
        ?>
        <h3>Opera Video Access (Test Mode)</h3>
        <table class="form-table">
            <tr>
                <th><label for="has_paid_membership">Membership Type</label></th>
                <td>
                    <label>
                        <input type="checkbox" 
                               name="has_paid_membership" 
                               id="has_paid_membership" 
                               value="1" 
                               <?php checked($is_paid); ?>>
                        Has Paid Membership (Test Mode Only)
                    </label>
                    <p class="description">
                        <strong>Test Mode:</strong> This checkbox simulates paid membership status. 
                        When unchecked, user has Free membership (logged in but no paid access). 
                        This will be replaced by actual membership plugin integration.
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Save test membership field
     */
    public function save_test_membership_field($user_id) {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        if (isset($_POST['has_paid_membership'])) {
            update_user_meta($user_id, '_has_paid_membership', true);
        } else {
            delete_user_meta($user_id, '_has_paid_membership');
        }
    }
    
    /**
     * Check if user has paid membership (test mode)
     */
    public static function user_has_paid_membership($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        // Admins always considered paid for testing
        if (user_can($user_id, 'manage_options')) {
            return true;
        }
        
        return (bool) get_user_meta($user_id, '_has_paid_membership', true);
    }
    
    /**
     * Display admin notice when in test mode
     */
    public function test_mode_notice() {
        // Only show on relevant pages
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->post_type, ['video', 'production'])) {
            return;
        }
        
        ?>
        <div class="notice notice-warning">
            <p>
                <strong>Opera Video Plugin - Test Mode Active</strong><br>
                Membership access is being simulated via user meta flags. 
                Configure actual membership on user profile pages. 
                This notice will disappear when a membership plugin is installed.
            </p>
        </div>
        <?php
    }
    
    /**
     * Helper: Set user as paid member (for testing)
     */
    public static function set_user_paid($user_id) {
        update_user_meta($user_id, '_has_paid_membership', true);
    }
    
    /**
     * Helper: Set user as free member (for testing)
     */
    public static function set_user_free($user_id) {
        delete_user_meta($user_id, '_has_paid_membership');
    }
}

// Initialize test mode
new OVP_Test_Mode();
