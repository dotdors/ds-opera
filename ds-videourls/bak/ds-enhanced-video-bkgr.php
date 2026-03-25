<?php 
/*
Plugin Name: DS Responsive Video Background
Description: Adds custom meta box for video URLs and provides display functions/shortcodes
Version: 2.0
Author: Dabbled Studios
*/

class ResponsiveVideoBackground {
    
    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_video_meta_box']);
        add_action('save_post', [$this, 'save_video_meta_box']);
        add_shortcode('video-background', [$this, 'video_shortcode']);
        add_action('wp_head', [$this, 'add_video_styles']);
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
     * Render the custom meta box
     */
    public function render_video_meta_box($post) {
        wp_nonce_field('save_video_urls', 'video_urls_nonce');
        
        $desktop_video_url = get_post_meta($post->ID, 'desktop_video_url', true);
        $mobile_video_url = get_post_meta($post->ID, 'mobile_video_url', true);
        ?>
        <style>
        .video-meta-box { margin: 15px 0; }
        .video-meta-box label { display: block; font-weight: 600; margin-bottom: 5px; }
        .video-meta-box input[type="url"] { width: 100%; max-width: 600px; }
        .video-meta-box .description { font-style: italic; color: #666; margin-top: 5px; }
        </style>
        
        <p><strong>Note:</strong> Background video settings for the homepage.</p>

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

        $desktop_video_url = isset($_POST['desktop_video_url']) ? esc_url_raw($_POST['desktop_video_url']) : '';
        $mobile_video_url = isset($_POST['mobile_video_url']) ? esc_url_raw($_POST['mobile_video_url']) : '';

        update_post_meta($post_id, 'desktop_video_url', $desktop_video_url);
        update_post_meta($post_id, 'mobile_video_url', $mobile_video_url);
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
        </style>
        <?php
    }
    
    /**
     * Display video background
     */
    public function display_video_background($post_id = null, $options = []) {
        if (!$post_id) {
            global $post;
            $post_id = $post->ID;
        }
        
        $desktop_video_url = get_post_meta($post_id, 'desktop_video_url', true);
        $mobile_video_url = get_post_meta($post_id, 'mobile_video_url', true);
        
        if (empty($desktop_video_url)) {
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
            'autoplay' => true,
            'muted' => true,
            'loop' => true
        ];
        
        $options = wp_parse_args($options, $defaults);
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($options['container_class']); ?>">
            <?php if ($options['show_overlay']): ?>
                <div class="video-background-overlay"></div>
            <?php endif; ?>
            
            <video id="responsive-bg-video" 
                   <?php echo $options['autoplay'] ? 'autoplay' : ''; ?>
                   <?php echo $options['muted'] ? 'muted' : ''; ?>
                   <?php echo $options['loop'] ? 'loop' : ''; ?>
                   playsinline>
                <source src="<?php echo esc_url($desktop_video_url); ?>" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>
        
        <script>
        (function() {
            // Function to decode HTML entities
            function decodeHtmlEntities(str) {
                var textArea = document.createElement('textarea');
                textArea.innerHTML = str;
                return textArea.value;
            }
            
            function setVideoSource() {
                var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
                var video = document.getElementById('responsive-bg-video');
                
                if (!video) return;
                
                // Decode the URLs to handle &amp; issues
                var desktopUrl = decodeHtmlEntities('<?php echo esc_js($desktop_video_url); ?>');
                var mobileUrl = decodeHtmlEntities('<?php echo esc_js($mobile_video_url); ?>');
                
                var videoSource = (screenWidth <= 760) ? mobileUrl : desktopUrl;
                
                if (video.src !== videoSource) {
                    var wasPlaying = !video.paused;
                    video.src = videoSource;
                    video.load();
                    
                    if (wasPlaying && <?php echo $options['autoplay'] ? 'true' : 'false'; ?>) {
                        video.play().catch(function(e) {
                            console.log('Autoplay prevented:', e);
                        });
                    }
                }
                
                // iOS handling
                var isiOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                if (isiOS || <?php echo $options['show_controls'] ? 'true' : 'false'; ?>) {
                    video.setAttribute("controls", "controls");
                } else {
                    video.removeAttribute("controls");
                }
            }
            
            // Initial setup and resize listener
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', setVideoSource);
            } else {
                setVideoSource();
            }
            
            window.addEventListener('resize', setVideoSource);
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
            'autoplay' => 'true',
            'muted' => 'true',
            'loop' => 'true',
            'class' => 'video-background-container'
        ], $atts);
        
        $options = [
            'container_class' => $atts['class'],
            'show_overlay' => ($atts['overlay'] === 'true'),
            'show_controls' => ($atts['controls'] === 'true'),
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