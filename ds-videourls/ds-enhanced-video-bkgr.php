<?php 
/*
Plugin Name: DS Responsive Video Background
Description: Adds custom meta box for video URLs and provides display functions/shortcodes with image fallbacks
Version: 2.1
Author: Dabbled Studios
*/

class ResponsiveVideoBackground {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_video_meta_box']);
        add_action('save_post', [$this, 'save_video_meta_box']);
        add_shortcode('video-background', [$this, 'video_shortcode']);
        add_action('wp_head', [$this, 'add_video_styles']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    }
    
    /**
     * Add meta box (Home page only)
     */
    public function add_video_meta_box($post_type) {
        // Only add to pages
        if ($post_type !== 'page') return;
        
        // Only add to the designated home page
        $home_page_id = get_option('page_on_front');
        if (!$home_page_id) return;
        
        // Get current post ID
        global $post;
        if (!$post || $post->ID != $home_page_id) return;

        add_meta_box(
            'video_meta_box',
            'Home Page Video Background',
            [$this, 'render_video_meta_box'],
            'page',
            'normal',
            'high'
        );
    }
    
    /**
     * Render the enhanced meta box
     */
    public function render_video_meta_box($post) {
        wp_nonce_field('save_video_urls', 'video_urls_nonce');
        
        $desktop_video_url = get_post_meta($post->ID, 'desktop_video_url', true);
        $mobile_video_url = get_post_meta($post->ID, 'mobile_video_url', true);
        $fallback_image_id = get_post_meta($post->ID, 'fallback_image_id', true);
        $override_all_image = get_post_meta($post->ID, 'override_all_image', true);
        $override_mobile_image = get_post_meta($post->ID, 'override_mobile_image', true);
        
        // Get image URL for preview
        $fallback_image_url = '';
        if ($fallback_image_id) {
            $fallback_image_url = wp_get_attachment_image_url($fallback_image_id, 'medium');
        }
        ?>
        <style>
        .video-meta-box { margin: 15px 0; }
        .video-meta-box label { display: block; font-weight: 600; margin-bottom: 5px; }
        .video-meta-box input[type="url"] { width: 100%; max-width: 600px; }
        .video-meta-box .description { font-style: italic; color: #666; margin-top: 5px; }
        .video-meta-section { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 4px; }
        .video-meta-section h4 { margin-top: 0; color: #23282d; }
        .override-options { background: #f9f9f9; }
        .image-preview { margin-top: 10px; }
        .image-preview img { max-width: 200px; height: auto; border: 1px solid #ddd; }
        .button.remove-image { color: #a00; margin-left: 10px; }
        .checkbox-group { display: flex; gap: 20px; flex-wrap: wrap; }
        .checkbox-group label { display: flex; align-items: center; font-weight: normal; }
        .checkbox-group input[type="checkbox"] { margin-right: 8px; }
        </style>
        
        <p><strong>Note:</strong> Background video settings for the homepage with image fallback options.</p>

        <!-- Video URLs Section -->
        <div class="video-meta-section">
            <h4>🎥 Video Settings</h4>
            
            <div class="video-meta-box">
                <label for="desktop_video_url">Desktop Video URL:</label>
                <input type="url" id="desktop_video_url" name="desktop_video_url" 
                       value="<?php echo esc_attr($desktop_video_url); ?>" 
                       placeholder="https://player.vimeo.com/external/123456.mp4">
                <p class="description">Direct link to MP4 file for desktop viewers</p>
            </div>

            <div class="video-meta-box">
                <label for="mobile_video_url">Mobile Video URL:</label>
                <input type="url" id="mobile_video_url" name="mobile_video_url" 
                       value="<?php echo esc_attr($mobile_video_url); ?>"
                       placeholder="https://player.vimeo.com/external/123456-mobile.mp4">
                <p class="description">Direct link to MP4 file for mobile viewers (optional - will use desktop if empty)</p>
            </div>
        </div>

        <!-- Fallback Image Section -->
        <div class="video-meta-section">
            <h4>🖼️ Fallback Image</h4>
            
            <div class="video-meta-box">
                <label>Background Image:</label>
                <input type="hidden" id="fallback_image_id" name="fallback_image_id" value="<?php echo esc_attr($fallback_image_id); ?>">
                
                <button type="button" id="select_fallback_image" class="button">
                    <?php echo $fallback_image_id ? 'Change Image' : 'Select Image'; ?>
                </button>
                
                <?php if ($fallback_image_id): ?>
                    <button type="button" id="remove_fallback_image" class="button remove-image">Remove Image</button>
                <?php endif; ?>
                
                <div class="image-preview" id="fallback_image_preview">
                    <?php if ($fallback_image_url): ?>
                        <img src="<?php echo esc_url($fallback_image_url); ?>" alt="Fallback image preview">
                    <?php endif; ?>
                </div>
                
                <p class="description">Image to show if video fails to load or when video is disabled</p>
            </div>
        </div>

        <!-- Override Options Section -->
        <div class="video-meta-section override-options">
            <h4>⚙️ Override Options</h4>
            
            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="override_all_image" value="1" <?php checked($override_all_image, '1'); ?>>
                    Use image instead of video everywhere
                </label>
                
                <label>
                    <input type="checkbox" name="override_mobile_image" value="1" <?php checked($override_mobile_image, '1'); ?>>
                    Use image instead of video on mobile only
                </label>
            </div>
            
            <p class="description">
                <strong>Override everywhere:</strong> Useful for testing or if you want to switch to image permanently.<br>
                <strong>Override mobile only:</strong> Good for performance on mobile devices.
            </p>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Media uploader for fallback image
            var mediaUploader;
            
            $('#select_fallback_image').click(function(e) {
                e.preventDefault();
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: 'Select Fallback Image',
                    button: {
                        text: 'Use This Image'
                    },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $('#fallback_image_id').val(attachment.id);
                    $('#fallback_image_preview').html('<img src="' + attachment.sizes.medium.url + '" alt="Fallback image preview">');
                    $('#select_fallback_image').text('Change Image');
                    
                    // Add remove button if not present
                    if (!$('#remove_fallback_image').length) {
                        $('#select_fallback_image').after('<button type="button" id="remove_fallback_image" class="button remove-image">Remove Image</button>');
                    }
                });
                
                mediaUploader.open();
            });
            
            // Remove image handler
            $(document).on('click', '#remove_fallback_image', function(e) {
                e.preventDefault();
                $('#fallback_image_id').val('');
                $('#fallback_image_preview').empty();
                $('#select_fallback_image').text('Select Image');
                $(this).remove();
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save the custom field values
     */
    public function save_video_meta_box($post_id) {
        if (!isset($_POST['video_urls_nonce']) || !wp_verify_nonce($_POST['video_urls_nonce'], 'save_video_urls')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_page', $post_id)) return;

        // Save video URLs
        $desktop_video_url = isset($_POST['desktop_video_url']) ? esc_url_raw($_POST['desktop_video_url']) : '';
        $mobile_video_url = isset($_POST['mobile_video_url']) ? esc_url_raw($_POST['mobile_video_url']) : '';
        
        // Save image and override options
        $fallback_image_id = isset($_POST['fallback_image_id']) ? intval($_POST['fallback_image_id']) : '';
        $override_all_image = isset($_POST['override_all_image']) ? '1' : '';
        $override_mobile_image = isset($_POST['override_mobile_image']) ? '1' : '';

        update_post_meta($post_id, 'desktop_video_url', $desktop_video_url);
        update_post_meta($post_id, 'mobile_video_url', $mobile_video_url);
        update_post_meta($post_id, 'fallback_image_id', $fallback_image_id);
        update_post_meta($post_id, 'override_all_image', $override_all_image);
        update_post_meta($post_id, 'override_mobile_image', $override_mobile_image);
    }
    
    /**
     * Enqueue scripts for admin
     */
    public function enqueue_scripts($hook) {
        global $post;
        
        // Only on post edit pages and only for homepage
        if ($hook !== 'post.php' && $hook !== 'post-new.php') return;
        if (!$post) return;
        
        $home_page_id = get_option('page_on_front');
        if (!$home_page_id || $post->ID != $home_page_id) return;
        
        wp_enqueue_media();
        wp_enqueue_script('jquery');
    }
    
    /**
     * Add CSS styles to head
     */
    public function add_video_styles() {
        ?>
        <style>
        .video-background-container {
            position: relative;
            width: 100%;
            height: 100vh;
            overflow: hidden;
        }
        
        .video-background-container video {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translateX(-50%) translateY(-50%);
            object-fit: cover;
        }
        
        .video-background-container .fallback-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        
        .video-background-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: 1;
        }
        
        .video-background-content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .video-toggle-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }
        
        .video-toggle-button:hover {
            background: rgba(0, 0, 0, 0.9);
            transform: scale(1.05);
        }
        
        @media (max-width: 768px) {
            .video-toggle-button {
                bottom: 15px;
                right: 15px;
                padding: 8px 12px;
                font-size: 11px;
            }
        }
        </style>
        <?php
    }
    
    /**
     * Enhanced display video background with image fallback support
     */
    public function display_video_background($post_id = null, $options = []) {
        if (!$post_id) {
            global $post;
            $post_id = $post->ID;
        }
        
        $desktop_video_url = get_post_meta($post_id, 'desktop_video_url', true);
        $mobile_video_url = get_post_meta($post_id, 'mobile_video_url', true);
        $fallback_image_id = get_post_meta($post_id, 'fallback_image_id', true);
        $override_all_image = get_post_meta($post_id, 'override_all_image', true);
        $override_mobile_image = get_post_meta($post_id, 'override_mobile_image', true);
        
        // Get fallback image URL
        $fallback_image_url = '';
        if ($fallback_image_id) {
            $fallback_image_url = wp_get_attachment_image_url($fallback_image_id, 'full');
        }
        
        // If no video and no image, return empty
        if (empty($desktop_video_url) && empty($fallback_image_url)) {
            return '';
        }
        
        // Decode HTML entities in URLs (fix &amp; issues)
        $desktop_video_url = html_entity_decode($desktop_video_url);
        $mobile_video_url = html_entity_decode($mobile_video_url);
        
        // If no mobile video, use desktop
        if (empty($mobile_video_url)) {
            $mobile_video_url = $desktop_video_url;
        }
        
        $defaults = [
            'container_class' => 'video-background-container',
            'show_overlay' => false,
            'show_controls' => false,
            'show_toggle' => true, // New option for user toggle
            'autoplay' => true,
            'muted' => true,
            'loop' => true
        ];
        
        $options = wp_parse_args($options, $defaults);
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($options['container_class']); ?>" 
             data-desktop-video="<?php echo esc_attr($desktop_video_url); ?>"
             data-mobile-video="<?php echo esc_attr($mobile_video_url); ?>"
             data-fallback-image="<?php echo esc_attr($fallback_image_url); ?>"
             data-override-all="<?php echo esc_attr($override_all_image); ?>"
             data-override-mobile="<?php echo esc_attr($override_mobile_image); ?>">
             
            <?php if ($options['show_overlay']): ?>
                <div class="video-background-overlay"></div>
            <?php endif; ?>
            
            <!-- Fallback image (shown by default if override is set) -->
            <?php if ($fallback_image_url): ?>
                <div class="fallback-image" style="background-image: url('<?php echo esc_url($fallback_image_url); ?>');"></div>
            <?php endif; ?>
            
            <!-- Video element -->
            <video id="responsive-bg-video" 
                   <?php echo $options['autoplay'] ? 'autoplay' : ''; ?>
                   <?php echo $options['muted'] ? 'muted' : ''; ?>
                   <?php echo $options['loop'] ? 'loop' : ''; ?>
                   playsinline
                   style="display: none;">
                <source src="" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            
            <!-- User toggle button -->
            <?php if ($options['show_toggle']): ?>
                <button class="video-toggle-button" id="video-toggle-btn">
                    📷 Image
                </button>
            <?php endif; ?>
        </div>
        
        <script>
        (function() {
            'use strict';
            
            const container = document.querySelector('.<?php echo esc_js($options['container_class']); ?>');
            if (!container) return;
            
            const video = document.getElementById('responsive-bg-video');
            const fallbackImage = container.querySelector('.fallback-image');
            const toggleBtn = document.getElementById('video-toggle-btn');
            
            // Get data attributes
            const desktopVideoUrl = container.dataset.desktopVideo;
            const mobileVideoUrl = container.dataset.mobileVideo;
            const fallbackImageUrl = container.dataset.fallbackImage;
            const overrideAll = container.dataset.overrideAll === '1';
            const overrideMobile = container.dataset.overrideMobile === '1';
            
            let showingVideo = false;
            let isMobile = window.innerWidth <= 768;
            
            // Check for reduced motion preference
            const prefersReducedMotion = window.matchMedia && 
                window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            
            // Determine initial state
            function shouldShowVideo() {
                if (overrideAll) return false;
                if (overrideMobile && isMobile) return false;
                if (prefersReducedMotion) return false;
                return desktopVideoUrl && (mobileVideoUrl || !isMobile);
            }
            
            function showVideo() {
                if (!video || !desktopVideoUrl) return;
                
                const videoUrl = isMobile ? mobileVideoUrl : desktopVideoUrl;
                
                video.style.display = 'block';
                if (fallbackImage) fallbackImage.style.display = 'none';
                
                if (video.src !== videoUrl) {
                    video.src = videoUrl;
                    video.load();
                    
                    if (<?php echo $options['autoplay'] ? 'true' : 'false'; ?>) {
                        video.play().catch(function(e) {
                            console.log('Autoplay prevented, showing image fallback');
                            showImage();
                        });
                    }
                }
                
                showingVideo = true;
                if (toggleBtn) toggleBtn.textContent = '🎥 Video';
                
                // Handle iOS
                const isiOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
                if (isiOS || <?php echo $options['show_controls'] ? 'true' : 'false'; ?>) {
                    video.setAttribute("controls", "controls");
                } else {
                    video.removeAttribute("controls");
                }
            }
            
            function showImage() {
                if (!fallbackImage) return;
                
                video.style.display = 'none';
                fallbackImage.style.display = 'block';
                showingVideo = false;
                if (toggleBtn) toggleBtn.textContent = '📷 Image';
            }
            
            // Toggle function
            function toggleVideoImage() {
                if (showingVideo) {
                    showImage();
                    localStorage.setItem('ds-video-bg-preference', 'image');
                } else {
                    if (desktopVideoUrl) {
                        showVideo();
                        localStorage.setItem('ds-video-bg-preference', 'video');
                    }
                }
            }
            
            // Set initial state
            function initialize() {
                isMobile = window.innerWidth <= 768;
                
                // Check user preference
                const userPreference = localStorage.getItem('ds-video-bg-preference');
                
                if (userPreference === 'image' || !shouldShowVideo()) {
                    showImage();
                } else if (userPreference === 'video' && shouldShowVideo()) {
                    showVideo();
                } else {
                    // Default behavior
                    if (shouldShowVideo()) {
                        showVideo();
                    } else {
                        showImage();
                    }
                }
            }
            
            // Event listeners
            if (toggleBtn) {
                toggleBtn.addEventListener('click', toggleVideoImage);
            }
            
            // Handle video errors
            if (video) {
                video.addEventListener('error', function() {
                    console.log('Video failed to load, showing image fallback');
                    showImage();
                });
            }
            
            // Handle resize
            window.addEventListener('resize', function() {
                const newIsMobile = window.innerWidth <= 768;
                if (newIsMobile !== isMobile) {
                    isMobile = newIsMobile;
                    if (showingVideo && shouldShowVideo()) {
                        showVideo(); // Reload with appropriate video
                    }
                }
            });
            
            // Initialize when ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initialize);
            } else {
                initialize();
            }
        })();
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Shortcode for video background
     */
    public function video_shortcode($atts, $content = '') {
        $atts = shortcode_atts([
            'post_id' => null,
            'overlay' => 'false',
            'controls' => 'false',
            'toggle' => 'true',
            'autoplay' => 'true',
            'muted' => 'true',
            'loop' => 'true',
            'class' => 'video-background-container'
        ], $atts);
        
        $options = [
            'container_class' => $atts['class'],
            'show_overlay' => ($atts['overlay'] === 'true'),
            'show_controls' => ($atts['controls'] === 'true'),
            'show_toggle' => ($atts['toggle'] === 'true'),
            'autoplay' => ($atts['autoplay'] === 'true'),
            'muted' => ($atts['muted'] === 'true'),
            'loop' => ($atts['loop'] === 'true')
        ];
        
        $output = $this->display_video_background($atts['post_id'], $options);
        
        if (!empty($content)) {
            $output .= '<div class="video-background-content">' . do_shortcode($content) . '</div>';
        }
        
        return $output;
    }
}

// Initialize the plugin
new ResponsiveVideoBackground();

// Global function for theme use
function display_responsive_video($post_id = null, $options = []) {
    global $responsive_video_bg;
    if (!$responsive_video_bg) {
        $responsive_video_bg = new ResponsiveVideoBackground();
    }
    return $responsive_video_bg->display_video_background($post_id, $options);
}
?>