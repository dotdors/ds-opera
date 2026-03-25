<?php
// Register Production CPT and Video CPT
add_action('init', function() {

    // --------------------------
    // Production CPT
    // --------------------------
    // Get custom labels from settings
    $singular = OVP_Settings::get_option('production_label_singular', 'Production');
    $plural = OVP_Settings::get_option('production_label_plural', 'Productions');

    $production_labels = [
        'name'                  => $plural,
        'singular_name'         => $singular,
        'menu_name'             => $plural,
        'name_admin_bar'        => $singular,
        'add_new'               => 'Add New',
        'add_new_item'          => 'Add New ' . $singular,
        'new_item'              => 'New ' . $singular,
        'edit_item'             => 'Edit ' . $singular,
        'view_item'             => 'View ' . $singular,
        'all_items'             => 'All ' . $plural,
        'search_items'          => 'Search ' . $plural,
        'parent_item_colon'     => 'Parent ' . $plural . ':',
        'not_found'             => 'No ' . strtolower($plural) . ' found.',
        'not_found_in_trash'    => 'No ' . strtolower($plural) . ' found in Trash.',
    ];

    $production_args = [
        'labels'             => $production_labels,
        'public'             => true,
        'show_in_rest'       => true,
        'supports'           => ['title', 'editor', 'thumbnail', 'excerpt'],
        'has_archive'        => true,
        'rewrite'            => ['slug' => 'production'],
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-video-alt2',
        'capability_type'    => 'post',
    ];

    register_post_type('production', $production_args);

    // --------------------------
    // Video CPT
    // --------------------------
    $video_labels = [
        'name'               => 'Videos',
        'singular_name'      => 'Video',
        'menu_name'          => 'Videos',
        'name_admin_bar'     => 'Video',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Video',
        'edit_item'          => 'Edit Video',
        'new_item'           => 'New Video',
        'view_item'          => 'View Video',
        'all_items'          => 'All Videos',
        'search_items'       => 'Search Videos',
        'not_found'          => 'No videos found.',
        'not_found_in_trash' => 'No videos found in Trash.'
    ];

    $video_args = [
        'labels'             => $video_labels,
        'public'             => true,
        'show_in_rest'       => true,
        'supports'           => ['title', 'editor', 'thumbnail', 'excerpt'],
        'has_archive'        => true,
        'rewrite'            => ['slug' => 'video'], // explicit slug
        'menu_position'      => 6,
        'menu_icon'          => 'dashicons-video-alt3',
        'capability_type'    => 'post',
    ];

    register_post_type('video', $video_args);

    // --------------------------
    // Video Categories Taxonomy
    // --------------------------
    $taxonomy_labels = [
        'name'              => 'Video Categories',
        'singular_name'     => 'Video Category',
        'search_items'      => 'Search Categories',
        'all_items'         => 'All Categories',
        'parent_item'       => 'Parent Category',
        'parent_item_colon' => 'Parent Category:',
        'edit_item'         => 'Edit Category',
        'update_item'       => 'Update Category',
        'add_new_item'      => 'Add New Category',
        'new_item_name'     => 'New Category Name',
        'menu_name'         => 'Categories'
    ];

    $taxonomy_args = [
        'labels'            => $taxonomy_labels,
        'public'            => true,
        'show_in_rest'      => true,
        'hierarchical'      => true,
        'show_admin_column' => true, // Shows in admin list table
        'rewrite'           => ['slug' => 'video-category'],
    ];

    register_taxonomy('video_category', ['video'], $taxonomy_args);
    // --------------------------
    // Production Type Taxonomy
    // --------------------------
    $singular = OVP_Settings::get_option('production_label_singular', 'Production');
    
    $production_type_labels = [
        'name'                       => $singular . ' Types',
        'singular_name'              => $singular . ' Type',
        'menu_name'                  => 'Types',
        'all_items'                  => 'All Types',
        'edit_item'                  => 'Edit Type',
        'view_item'                  => 'View Type',
        'update_item'                => 'Update Type',
        'add_new_item'               => 'Add New Type',
        'new_item_name'              => 'New Type Name',
        'parent_item'                => 'Parent Type',
        'parent_item_colon'          => 'Parent Type:',
        'search_items'               => 'Search Types',
        'popular_items'              => 'Popular Types',
        'separate_items_with_commas' => 'Separate types with commas',
        'add_or_remove_items'        => 'Add or remove types',
        'choose_from_most_used'      => 'Choose from most used types',
        'not_found'                  => 'No types found',
    ];
    
    $production_type_args = [
        'labels'            => $production_type_labels,
        'public'            => true,
        'show_in_rest'      => true,
        'hierarchical'      => true, // Like categories
        'show_admin_column' => true, // Shows in admin list table
        'rewrite'           => ['slug' => 'production-type'],
        'show_in_nav_menus' => true,
    ];
    
    register_taxonomy('production_type', ['production'], $production_type_args);

});

class OVP_Production_Meta {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_primary_video_meta_box']);
        add_action('save_post_production', [$this, 'save_primary_video_meta']);
    }
    
    /**
     * Add primary video selection meta box
     */
    public function add_primary_video_meta_box() {
        add_meta_box(
            'ovp_primary_video',
            'Primary/Featured Video',
            [$this, 'render_primary_video_meta_box'],
            'production',
            'side',
            'high'
        );
    }
    
    /**
     * Render primary video meta box
     */
    public function render_primary_video_meta_box($post) {
        wp_nonce_field('ovp_primary_video_meta', 'ovp_primary_video_nonce');
        
        $primary_video_id = get_post_meta($post->ID, '_ovp_primary_video_id', true);
        
        // Get all videos assigned to this production
        $videos = get_posts([
            'post_type' => 'video',
            'meta_key' => '_ovp_production_id',
            'meta_value' => $post->ID,
            'numberposts' => -1,
            'post_status' => 'any',
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
        
        ?>
        <div class="ovp-primary-video-selector">
            <?php if (empty($videos)): ?>
                <p class="description">No videos have been assigned to this production yet. Create videos and link them to this production first.</p>
            <?php else: ?>
                <p class="description">Select which video should be featured on the production page. This can be changed over time (e.g., trailer → full film).</p>
                
                <select name="ovp_primary_video_id" id="ovp_primary_video_id" style="width: 100%;">
                    <option value="">-- No Primary Video --</option>
                    <?php foreach ($videos as $video): ?>
                        <option value="<?php echo $video->ID; ?>" <?php selected($primary_video_id, $video->ID); ?>>
                            <?php echo esc_html($video->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if ($primary_video_id): 
                    $primary_video = get_post($primary_video_id);
                    if ($primary_video):
                        $thumbnail = get_post_meta($primary_video_id, '_ovp_video_thumbnail', true);
                        $duration = get_post_meta($primary_video_id, '_ovp_video_duration', true);
                ?>
                    <div class="ovp-primary-preview" style="margin-top: 15px; padding: 10px; background: #f5f5f5; border-radius: 4px;">
                        <strong>Current Primary:</strong><br>
                        <?php if ($thumbnail): ?>
                            <img src="<?php echo esc_url($thumbnail); ?>" style="width: 100%; height: auto; margin: 10px 0; border-radius: 4px;">
                        <?php endif; ?>
                        <div style="font-size: 0.9em;">
                            <?php echo esc_html($primary_video->post_title); ?>
                            <?php if ($duration): ?>
                                <br><span style="color: #666;">Duration: <?php echo gmdate('G:i:s', $duration); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php 
                    endif;
                endif; ?>
                
            <?php endif; ?>
        </div>
        
        <style>
        .ovp-primary-video-selector select {
            margin-top: 10px;
        }
        </style>
        <?php
    }
    
    /**
     * Save primary video meta
     */
    public function save_primary_video_meta($post_id) {
        if (!isset($_POST['ovp_primary_video_nonce']) || !wp_verify_nonce($_POST['ovp_primary_video_nonce'], 'ovp_primary_video_meta')) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        if (isset($_POST['ovp_primary_video_id'])) {
            $video_id = intval($_POST['ovp_primary_video_id']);
            
            if ($video_id > 0) {
                // Verify the video is actually assigned to this production
                $video_production = get_post_meta($video_id, '_ovp_production_id', true);
                if ($video_production == $post_id) {
                    update_post_meta($post_id, '_ovp_primary_video_id', $video_id);
                }
            } else {
                delete_post_meta($post_id, '_ovp_primary_video_id');
            }
        }
    }
}

// Initialize the production meta class
new OVP_Production_Meta();


/**
 * Create default production types
 */
function ovp_create_default_production_types() {
    $default_types = [
        'Film' => 'Full-length filmed productions',
        'Series' => 'Multi-episode series',
        'Documentary' => 'Documentary films and features',
        'Livestream' => 'Live streaming events and performances',
        'Special Event' => 'Special events and one-time performances'
    ];
    
    foreach ($default_types as $name => $description) {
        if (!term_exists($name, 'production_type')) {
            wp_insert_term($name, 'production_type', [
                'description' => $description
            ]);
        }
    }
}

// Create default production types on first run
add_action('init', function() {
    // Check if we've already created defaults
    if (!get_option('ovp_production_types_created')) {
        ovp_create_default_production_types();
        update_option('ovp_production_types_created', true);
    }
}, 99); // Run after taxonomy registration
?>