<?php
/**
 * Production Sponsor Functionality
  */


class OVP_Production_Sponsors {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_sponsor_meta_box']);
        add_action('save_post_production', [$this, 'save_sponsor_meta']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_media_uploader']);
    }
    
    /**
     * Add sponsor meta box to productions
     */
    public function add_sponsor_meta_box() {
        add_meta_box(
            'ovp_production_sponsor',
            'Production Sponsor',
            [$this, 'render_sponsor_meta_box'],
            'production',
            'side',
            'default'
        );
    }
    
    /**
     * Enqueue media uploader for production edit screen
     */
    public function enqueue_media_uploader($hook) {
        global $post_type;
        
        if (($hook === 'post.php' || $hook === 'post-new.php') && $post_type === 'production') {
            wp_enqueue_media();
        }
    }
    
    /**
     * Render sponsor meta box
     */
    public function render_sponsor_meta_box($post) {
        wp_nonce_field('ovp_production_sponsor_meta', 'ovp_production_sponsor_nonce');
        
$sponsor_name = get_post_meta($post->ID, '_ovp_production_sponsor_name', true);
$sponsor_link = get_post_meta($post->ID, '_ovp_production_sponsor_link', true);
$sponsor_logo_id = get_post_meta($post->ID, '_ovp_production_sponsor_logo_id', true);
        $sponsor_logo_url = $sponsor_logo_id ? wp_get_attachment_image_url($sponsor_logo_id, 'medium') : '';
        
        ?>
        <div class="ovp-sponsor-fields">
            <p><strong>Add a sponsor for this production</strong></p>
            
            <table class="form-table">
                <tr>
                    <th><label for="ovp_sponsor_name">Sponsor Name:</label></th>
                    <td>
                        <input type="text" 
                               name="ovp_sponsor_name" 
                               id="ovp_sponsor_name" 
                               value="<?php echo esc_attr($sponsor_name); ?>" 
                               class="widefat"
                               placeholder="e.g., ABC Corporation">
                    </td>
                </tr>
                
                <tr>
                    <th><label for="ovp_sponsor_link">Sponsor URL:</label></th>
                    <td>
                        <input type="url" 
                               name="ovp_sponsor_link" 
                               id="ovp_sponsor_link" 
                               value="<?php echo esc_url($sponsor_link); ?>" 
                               class="widefat"
                               placeholder="https://sponsorwebsite.com">
                        <p class="description">Optional link to sponsor's website</p>
                    </td>
                </tr>
                
                <tr>
                    <th><label>Sponsor Logo:</label></th>
                    <td>
                        <input type="hidden" 
                               name="ovp_sponsor_logo_id" 
                               id="ovp_sponsor_logo_id" 
                               value="<?php echo esc_attr($sponsor_logo_id); ?>">
                        
                        <div id="ovp_sponsor_logo_preview" style="margin-bottom: 10px;">
                            <?php if ($sponsor_logo_url): ?>
                                <img src="<?php echo esc_url($sponsor_logo_url); ?>" 
                                     style="max-width: 200px; height: auto; display: block;">
                            <?php endif; ?>
                        </div>
                        
                        <button type="button" 
                                class="button" 
                                id="ovp_sponsor_logo_upload_btn">
                            <?php echo $sponsor_logo_id ? 'Change Logo' : 'Upload Logo'; ?>
                        </button>
                        
                        <?php if ($sponsor_logo_id): ?>
                            <button type="button" 
                                    class="button" 
                                    id="ovp_sponsor_logo_remove_btn" 
                                    style="margin-left: 5px;">
                                Remove Logo
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var mediaUploader;
            
            // Upload logo
            $('#ovp_sponsor_logo_upload_btn').on('click', function(e) {
                e.preventDefault();
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: 'Select Sponsor Logo',
                    button: {
                        text: 'Use this logo'
                    },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $('#ovp_sponsor_logo_id').val(attachment.id);
                    $('#ovp_sponsor_logo_preview').html('<img src="' + attachment.url + '" style="max-width: 200px; height: auto; display: block;">');
                    $('#ovp_sponsor_logo_upload_btn').text('Change Logo');
                    
                    if ($('#ovp_sponsor_logo_remove_btn').length === 0) {
                        $('<button type="button" class="button" id="ovp_sponsor_logo_remove_btn" style="margin-left: 5px;">Remove Logo</button>')
                            .insertAfter('#ovp_sponsor_logo_upload_btn');
                    }
                });
                
                mediaUploader.open();
            });
            
            // Remove logo (delegated event handler)
            $(document).on('click', '#ovp_sponsor_logo_remove_btn', function(e) {
                e.preventDefault();
                $('#ovp_sponsor_logo_id').val('');
                $('#ovp_sponsor_logo_preview').html('');
                $('#ovp_sponsor_logo_upload_btn').text('Upload Logo');
                $(this).remove();
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save sponsor metadata
     */
    public function save_sponsor_meta($post_id) {
        if (!isset($_POST['ovp_production_sponsor_nonce']) || 
            !wp_verify_nonce($_POST['ovp_production_sponsor_nonce'], 'ovp_production_sponsor_meta')) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save sponsor name
if (isset($_POST['ovp_sponsor_name'])) {
    update_post_meta($post_id, '_ovp_production_sponsor_name', sanitize_text_field($_POST['ovp_sponsor_name']));
} else {
    delete_post_meta($post_id, '_ovp_production_sponsor_name');
}

// Save sponsor link
if (isset($_POST['ovp_sponsor_link'])) {
    update_post_meta($post_id, '_ovp_production_sponsor_link', esc_url_raw($_POST['ovp_sponsor_link']));
} else {
    delete_post_meta($post_id, '_ovp_production_sponsor_link');
}

// Save sponsor logo ID
if (isset($_POST['ovp_sponsor_logo_id']) && !empty($_POST['ovp_sponsor_logo_id'])) {
    update_post_meta($post_id, '_ovp_production_sponsor_logo_id', intval($_POST['ovp_sponsor_logo_id']));
} else {
    delete_post_meta($post_id, '_ovp_production_sponsor_logo_id');
}
    }
}

// Initialize
new OVP_Production_Sponsors();

/**
 * Helper function to get production sponsor data
 * 
 * @param int $production_id Production post ID
 * @return array|null Array with sponsor data or null if no sponsor
 */
function ovp_get_production_sponsor($production_id) {
    $logo_id = get_post_meta($production_id, '_ovp_production_sponsor_logo_id', true);
    
    if (!$logo_id) {
        return null;
    }
    
    return [
        'name' => get_post_meta($production_id, '_ovp_production_sponsor_name', true) ?: 'Sponsor',
        'link' => get_post_meta($production_id, '_ovp_production_sponsor_link', true) ?: '',
        'logo_url' => wp_get_attachment_image_url($logo_id, 'medium'),
        'logo_id' => $logo_id
    ];
}
/**
 * Display production sponsor
 * Use in single-production.php template or wherever you want to show the sponsor
 * 
 * @param int $production_id Production post ID (optional, uses current post by default)
 * @param string $position Optional position class for styling
 */
function ovp_display_production_sponsor($production_id = null, $position = '') {
    if (!$production_id) {
        $production_id = get_the_ID();
    }
    
    $sponsor = ovp_get_production_sponsor($production_id);
    
    if (!$sponsor) {
        return;
    }
    
    $position_class = $position ? ' ovp-sponsor-' . esc_attr($position) : '';
    
    ?>
    <div class="ovp-production-sponsor<?php echo $position_class; ?>">
        <div class="ovp-sponsor-label">Sponsored by</div>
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