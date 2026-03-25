<?php
/**
 * Plugin Name: User Profile Display
 * Description: Adds custom profile image field and [user_profile] shortcode for displaying user avatar and name
 * Version: 1.0.0
 * Author: Nancy Dorsner
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add profile image field to user profile pages
 */
add_action('show_user_profile', 'upd_profile_image_field');
add_action('edit_user_profile', 'upd_profile_image_field');

function upd_profile_image_field($user) {
    $profile_image = get_user_meta($user->ID, 'upd_profile_image', true);
    ?>
    <h3>Profile Image</h3>
    <table class="form-table">
        <tr>
            <th><label for="upd_profile_image">Profile Image URL</label></th>
            <td>
                <input type="text" name="upd_profile_image" id="upd_profile_image" 
                       value="<?php echo esc_attr($profile_image); ?>" class="regular-text">
                <p class="description">Enter image URL or upload to media library and paste URL here</p>
                <?php if (!empty($profile_image)): ?>
                    <p><img src="<?php echo esc_url($profile_image); ?>" alt="Preview" style="max-width: 96px; margin-top: 10px; border-radius: 50%;"></p>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <?php
}

/**
 * Save profile image field
 */
add_action('personal_options_update', 'upd_save_profile_image');
add_action('edit_user_profile_update', 'upd_save_profile_image');

function upd_save_profile_image($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }
    
    if (isset($_POST['upd_profile_image'])) {
        update_user_meta($user_id, 'upd_profile_image', sanitize_text_field($_POST['upd_profile_image']));
    }
}

/**
 * Shortcode to display user profile (avatar + name)
 * Usage: [user_profile]
 * 
 * Optional attributes:
 * - avatar_size: Size in pixels (default: 96)
 * - show_name: true/false (default: true)
 * - default_image: URL to fallback image
 */
/**
 * Shortcode to display user profile (avatar + name)
 * Usage: [user_profile]
 * 
 * Optional attributes:
 * - avatar_size: Size in pixels (default: 96)
 * - show_name: true/false (default: true)
 * - default_image: URL to fallback image
 */
function upd_profile_shortcode($atts) {
    // Only show for logged-in users
    if (!is_user_logged_in()) {
        return '';
    }
    
    $atts = shortcode_atts(array(
        'avatar_size' => 96,
        'show_name' => true,
        'default_image' => '', // Optional fallback image URL
    ), $atts);
    
    $current_user = wp_get_current_user();
    
    // Get first and last name
    $first_name = get_user_meta($current_user->ID, 'first_name', true);
    $last_name = get_user_meta($current_user->ID, 'last_name', true);
    
    // Build full name, fallback to display name if names are empty
    if (!empty($first_name) || !empty($last_name)) {
        $full_name = trim($first_name . ' ' . $last_name);
    } else {
        $full_name = $current_user->display_name;
    }
    
    $profile_image = get_user_meta($current_user->ID, 'upd_profile_image', true);
    
    // Use fallback if no profile image set
    if (empty($profile_image) && !empty($atts['default_image'])) {
        $profile_image = $atts['default_image'];
    }
    
    ob_start();
    ?>
    <div class="upd-user-profile">
        <?php if (!empty($profile_image)): ?>
            <div class="upd-user-avatar">
                <img src="<?php echo esc_url($profile_image); ?>" 
                     alt="<?php echo esc_attr($full_name); ?>" 
                     width="<?php echo intval($atts['avatar_size']); ?>" 
                     height="<?php echo intval($atts['avatar_size']); ?>">
            </div>
        <?php endif; ?>
        
        <?php if (filter_var($atts['show_name'], FILTER_VALIDATE_BOOLEAN)): ?>
            <h2 class="upd-user-name"><?php echo esc_html($full_name); ?></h2>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('user_profile', 'upd_profile_shortcode');

/**
 * Enqueue basic styles
 */
function upd_enqueue_styles() {
    if (!is_user_logged_in()) {
        return;
    }
    
    $css = "
    .upd-user-profile {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .upd-user-avatar {
        margin-bottom: 1rem;
    }
    
    .upd-user-avatar img {
        border-radius: 50%;
        border: 3px solid #333;
        display: inline-block;
    }
    
    .upd-user-name {
        margin: 0;
        font-size: 1.5rem;
    }
    ";
    
    wp_add_inline_style('wp-block-library', $css);
}
add_action('wp_enqueue_scripts', 'upd_enqueue_styles');
/*

**Usage:**

Basic:
```
[user_profile]
```

With options:
```
[user_profile avatar_size="128" show_name="true"]
```

Avatar only:
```
[user_profile show_name="false"]
```

With fallback image:
```
[user_profile default_image="https://example.com/default-avatar.jpg"] */