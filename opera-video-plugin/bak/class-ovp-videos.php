<?php
// Handle relationships and rendering - CLEANED VERSION

// Meta box for linking video to a production (keep this - it's simple and works)
add_action('add_meta_boxes', function() {
    add_meta_box('ovp_video_production', 'Related Production', function($post) {
        $productions = get_posts(['post_type' => 'production', 'numberposts' => -1]);
        $selected = get_post_meta($post->ID, '_ovp_production_id', true);
        echo '<select name="ovp_production_id">';
        echo '<option value="">-- None --</option>';
        foreach ($productions as $prod) {
            $is_selected = selected($selected, $prod->ID, false);
            echo "<option value='{$prod->ID}' {$is_selected}>{$prod->post_title}</option>";
        }
        echo '</select>';
    }, 'video', 'side');
});

// Save relationship (keep this)
add_action('save_post_video', function($post_id) {
    if (isset($_POST['ovp_production_id'])) {
        update_post_meta($post_id, '_ovp_production_id', intval($_POST['ovp_production_id']));
    }
});

// Display videos on single production page (keep this - it's fine)
add_action('the_content', function($content) {
    if (is_singular('production')) {
        $production_id = get_the_ID();
        $videos = get_posts([
            'post_type' => 'video',
            'meta_key' => '_ovp_production_id',
            'meta_value' => $production_id,
            'numberposts' => -1
        ]);

        if ($videos) {
            $content .= '<div class="ovp-videos"><h2>Videos</h2><ul>';
            foreach ($videos as $video) {
                $content .= '<li><a href="' . get_permalink($video->ID) . '">' . esc_html($video->post_title) . '</a></li>';
            }
            $content .= '</ul></div>';
        }
    }
    return $content;
});

// REMOVE ALL THE OLD META BOX CODE - Replace with this simple one for now
// (The main editor from class-ovp-editor.php will handle the complex stuff)
add_action('add_meta_boxes', function() {
    // Only add this simple meta box if the custom editor is NOT active
    if (!class_exists('OVP_Custom_Editor')) {
        add_meta_box('ovp_video_vimeo_simple', 'Vimeo Video (Simple)', function($post) {
            wp_nonce_field('ovp_video_meta', 'ovp_video_nonce');
            $vimeo_url = get_post_meta($post->ID, '_ovp_vimeo_url', true);
            $video_type = get_post_meta($post->ID, '_ovp_vimeo_video_type', true);
            ?>
            <p>
                <label for="ovp_vimeo_url"><strong>Vimeo URL:</strong></label><br>
                <input type="url" id="ovp_vimeo_url" name="ovp_vimeo_url" value="<?php echo esc_attr($vimeo_url); ?>" class="widefat" placeholder="https://vimeo.com/123456789">
            </p>
            <?php if ($video_type === 'live_event'): ?>
                <p><strong>Type:</strong> Live Event</p>
            <?php endif; ?>
            <p class="description">Supports both regular videos and live events</p>
            <?php
        }, 'video', 'normal');
    }
});

// Updated save functionality using the new utility
add_action('save_post_video', function($post_id) {
    // Verify nonce
    if (!isset($_POST['ovp_video_nonce']) || !wp_verify_nonce($_POST['ovp_video_nonce'], 'ovp_video_meta')) {
        return;
    }
    
    // Check user permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Save Vimeo URL using new utility
    if (isset($_POST['ovp_vimeo_url'])) {
        $url = esc_url_raw($_POST['ovp_vimeo_url']);
        $old_url = get_post_meta($post_id, '_ovp_vimeo_url', true);
        
        update_post_meta($post_id, '_ovp_vimeo_url', $url);
        
        // If URL changed, process it with the new utility
        if ($url !== $old_url && !empty($url)) {
            // Parse URL using centralized utility
            if (class_exists('OVP_Vimeo_Utility')) {
                $parsed = OVP_Vimeo_Utility::parse_vimeo_url($url);
                
                if ($parsed['is_valid']) {
                    // Save parsed data
                    update_post_meta($post_id, '_ovp_vimeo_id', $parsed['id']);
                    update_post_meta($post_id, '_ovp_vimeo_video_type', $parsed['type']);
                    update_post_meta($post_id, '_ovp_vimeo_player_url', $parsed['player_url']);
                    update_post_meta($post_id, '_ovp_oembed_html', wp_kses_post($parsed['embed_code']));
                    
                    // Try to fetch additional metadata if token is available
                    $metadata = OVP_Vimeo_Utility::fetch_metadata($url);
                    if ($metadata) {
                        if (!empty($metadata['title'])) {
                            update_post_meta($post_id, '_ovp_video_title', sanitize_text_field($metadata['title']));
                        }
                        if (!empty($metadata['thumbnail_url'])) {
                            update_post_meta($post_id, '_ovp_video_thumbnail', esc_url_raw($metadata['thumbnail_url']));
                        }
                        if (isset($metadata['duration'])) {
                            update_post_meta($post_id, '_ovp_video_duration', intval($metadata['duration']));
                        }
                    }
                } else {
                    // Clear video data if URL is invalid
                    update_post_meta($post_id, '_ovp_vimeo_id', '');
                    update_post_meta($post_id, '_ovp_vimeo_video_type', '');
                    update_post_meta($post_id, '_ovp_oembed_html', '');
                }
            } else {
                // Fallback if utility class isn't loaded yet
                $matches = [];
                if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $matches)) {
                    update_post_meta($post_id, '_ovp_vimeo_id', $matches[1]);
                    update_post_meta($post_id, '_ovp_vimeo_video_type', 'video');
                }
            }
        } elseif (empty($url)) {
            // Clear all video data if URL is removed
            $video_meta_keys = [
                '_ovp_vimeo_id', '_ovp_vimeo_video_type', '_ovp_vimeo_player_url',
                '_ovp_oembed_html', '_ovp_video_title', '_ovp_video_thumbnail', '_ovp_video_duration'
            ];
            foreach ($video_meta_keys as $key) {
                delete_post_meta($post_id, $key);
            }
        }
    }
});

// Updated frontend display function
add_action('the_content', function($content) {
    if (!is_singular('video')) return $content;

    $post_id = get_the_ID();
    $oembed_html = get_post_meta($post_id, '_ovp_oembed_html', true);
    $video_type = get_post_meta($post_id, '_ovp_vimeo_video_type', true);
    $video_id = get_post_meta($post_id, '_ovp_vimeo_id', true);
    $player_url = get_post_meta($post_id, '_ovp_vimeo_player_url', true);
    
    $embed = '';
    
    if ($oembed_html) {
        // Use stored embed HTML (preferred - works for both video types)
        $embed = '<div class="ovp-video-player ovp-' . esc_attr($video_type) . '-player">' . $oembed_html . '</div>';
    } elseif ($player_url) {
        // Use stored player URL (backup)
        $embed = '<div class="ovp-video-player ovp-' . esc_attr($video_type) . '-player">
                    <div style="padding:56.25% 0 0 0;position:relative;">
                        <iframe src="' . esc_url($player_url) . '" 
                                frameborder="0" 
                                allow="autoplay; fullscreen; picture-in-picture' . ($video_type === 'live_event' ? '; encrypted-media; web-share' : '') . '" 
                                allowfullscreen 
                                style="position:absolute;top:0;left:0;width:100%;height:100%;">
                        </iframe>
                    </div>
                  </div>';
    } elseif ($video_id && $video_type === 'live_event') {
        // Fallback for live events
        $embed = '<div class="ovp-video-player ovp-live-event-player">
                    <div style="padding:56.25% 0 0 0;position:relative;">
                        <iframe src="https://vimeo.com/event/' . esc_attr($video_id) . '/embed/interaction" 
                                frameborder="0" 
                                allow="autoplay; fullscreen; picture-in-picture; encrypted-media; web-share" 
                                referrerpolicy="strict-origin-when-cross-origin" 
                                allowfullscreen 
                                style="position:absolute;top:0;left:0;width:100%;height:100%;">
                        </iframe>
                    </div>
                  </div>';
    } elseif ($video_id) {
        // Fallback for regular videos
        $embed = '<div class="ovp-video-player ovp-video-player-fallback">
                    <div style="padding:56.25% 0 0 0;position:relative;">
                        <iframe src="https://player.vimeo.com/video/' . esc_attr($video_id) . '" 
                                frameborder="0" 
                                allow="autoplay; fullscreen; picture-in-picture" 
                                allowfullscreen 
                                style="position:absolute;top:0;left:0;width:100%;height:100%;">
                        </iframe>
                    </div>
                  </div>';
    }
    
    if ($embed) {
        // Add some styling and metadata
        $video_meta = '';
        $duration = get_post_meta($post_id, '_ovp_video_duration', true);
        if ($duration) {
            $video_meta .= '<p class="ovp-video-duration">Duration: ' . gmdate('H:i:s', $duration) . '</p>';
        }
        
        if ($video_type === 'live_event') {
            $video_meta .= '<p class="ovp-video-type">Live Event</p>';
        }
        
        $content = $embed . $video_meta . $content;
    }

    return $content;
});

// Remove all the old oEmbed and debug functions - they're replaced by the utility class
?>
