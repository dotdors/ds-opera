<?php
/**
 * Centralized Vimeo URL and API handling utility
 * File: includes/class-ovp-vimeo-utility.php
 */

class OVP_Vimeo_Utility {
    
    /**
     * Parse and validate Vimeo URL, return standardized data
     */
    public static function parse_vimeo_url($url) {
        $url = trim($url);
        
        // Priority order: Check for live events FIRST (more specific)
        
        // Live event patterns (check these first!)
        if (preg_match('/vimeo\.com\/event\/(\d+)/', $url, $matches)) {
            return [
                'is_valid' => true,
                'type' => 'live_event',
                'id' => $matches[1],
                'original_url' => $url,
                'player_url' => 'https://vimeo.com/event/' . $matches[1] . '/embed/interaction',
                'api_endpoint' => 'https://api.vimeo.com/live_events/' . $matches[1],
                'fallback_api_endpoint' => 'https://api.vimeo.com/videos/' . $matches[1], // Fallback if live events API fails
                'embed_code' => self::generate_live_event_embed($matches[1])
            ];
        }
        
        // Regular video patterns (check after live events)
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $matches)) {
            return [
                'is_valid' => true,
                'type' => 'video',
                'id' => $matches[1],
                'original_url' => $url,
                'player_url' => 'https://player.vimeo.com/video/' . $matches[1],
                'api_endpoint' => 'https://api.vimeo.com/videos/' . $matches[1],
                'embed_code' => self::generate_video_embed($matches[1])
            ];
        }
        
        return [
            'is_valid' => false,
            'error' => 'Invalid Vimeo URL format'
        ];
    }
    
    /**
     * Generate embed code for live events
     */
private static function generate_live_event_embed($event_id) {
    $embed_code = '<div style="padding:56.25% 0 0 0;position:relative;">
                    <iframe src="https://vimeo.com/event/' . $event_id . '/embed/interaction" 
                            frameborder="0" 
                            allow="autoplay; fullscreen; picture-in-picture; encrypted-media; web-share" 
                            referrerpolicy="strict-origin-when-cross-origin" 
                            allowfullscreen 
                            style="position:absolute;top:0;left:0;width:100%;height:100%;">
                    </iframe>
                </div>';
    
    error_log('OVP Debug: Generated embed code: ' . $embed_code);
    return $embed_code;
}
    
    /**
     * Generate embed code for regular videos
     */
    private static function generate_video_embed($video_id) {
        return '<div style="padding:56.25% 0 0 0;position:relative;">
                    <iframe src="https://player.vimeo.com/video/' . $video_id . '" 
                            frameborder="0" 
                            allow="autoplay; fullscreen; picture-in-picture" 
                            allowfullscreen 
                            style="position:absolute;top:0;left:0;width:100%;height:100%;">
                    </iframe>
                </div>';
    }
    
    /**
     * Fetch metadata from Vimeo API (handles both video types)
     */
    public static function fetch_metadata($vimeo_url) {
        $parsed = self::parse_vimeo_url($vimeo_url);
        
        if (!$parsed['is_valid']) {
            error_log('OVP Debug: Invalid URL parse result: ' . print_r($parsed, true));
            return false;
        }
        
        // For live events, try to get basic info but don't rely on it
        if ($parsed['type'] === 'live_event') {
            error_log('OVP Debug: Live event detected, trying to get thumbnail info');
            
            $vimeo_token = OVP_Settings::get_option('vimeo_api_token');
            if (!empty($vimeo_token)) {
                // Try live events API to see what we can get
                $response = wp_remote_get($parsed['api_endpoint'], [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $vimeo_token,
                        'Content-Type' => 'application/json'
                    ],
                    'timeout' => 15
                ]);
                
                $response_code = wp_remote_retrieve_response_code($response);
                error_log('OVP Debug: Live events API Response Code: ' . $response_code);
                
                if (!is_wp_error($response) && $response_code === 200) {
                    $data = json_decode(wp_remote_retrieve_body($response), true);
                    error_log('OVP Debug: Live events API returned: ' . print_r(array_keys($data), true));
                    
                    // Check what thumbnail data is available
                    if (isset($data['pictures'])) {
                        error_log('OVP Debug: Pictures data structure: ' . print_r($data['pictures'], true));
                    }
                    
                    return self::parse_live_event_data($data, $parsed);
                } else {
                    error_log('OVP Debug: Live events API failed, using fallback data');
                }
            }
            
            // Fallback: Return basic live event data without API
            return [
                'type' => 'live_event',
                'id' => $parsed['id'],
                'title' => 'Live Event ' . $parsed['id'],
                'description' => '',
                'thumbnail_url' => '', // No thumbnail available
                'duration' => null,
                'player_url' => $parsed['player_url'],
                'embed_code' => $parsed['embed_code'],
                'status' => 'unknown'
            ];
        }
        
        // Regular video processing (unchanged)
        $vimeo_token = OVP_Settings::get_option('vimeo_api_token');
        if (empty($vimeo_token)) {
            error_log('OVP Debug: No Vimeo API token found');
            return false;
        }
        
        error_log('OVP Debug: Attempting regular video API call to: ' . $parsed['api_endpoint']);
        
        $response = wp_remote_get($parsed['api_endpoint'], [
            'headers' => [
                'Authorization' => 'Bearer ' . $vimeo_token,
                'Content-Type' => 'application/json'
            ],
            'timeout' => 15
        ]);
        
        if (is_wp_error($response)) {
            error_log('OVP Debug: WP Error: ' . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        error_log('OVP Debug: API Response Code: ' . $response_code);
        
        if ($response_code !== 200) {
            error_log('OVP Debug: Non-200 response. Full body: ' . $response_body);
            return false;
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('OVP Debug: JSON decode error: ' . json_last_error_msg());
            return false;
        }
        
        return self::parse_video_data($data, $parsed);
    }
    
    /**
     * Parse live event API response
     */
    private static function parse_live_event_data($data, $parsed) {
        // Live events have different API structure
        return [
            'type' => 'live_event',
            'id' => $parsed['id'],
            'title' => $data['title'] ?? 'Live Event',
            'description' => $data['description'] ?? '',
            'thumbnail_url' => isset($data['pictures']['sizes'][0]['link']) ? $data['pictures']['sizes'][0]['link'] : '',
            'duration' => null, // Live events don't have duration
            'player_url' => $parsed['player_url'],
            'embed_code' => $parsed['embed_code'],
            'status' => $data['status'] ?? 'unknown',
            'scheduled_start_time' => $data['scheduled_start_time'] ?? null,
            'started_at' => $data['started_at'] ?? null,
            'ended_at' => $data['ended_at'] ?? null
        ];
    }
    
    /**
     * Parse regular video API response  
     */
    private static function parse_video_data($data, $parsed) {
        $thumbnails = $data['pictures']['sizes'] ?? [];
        $largest = !empty($thumbnails) ? end($thumbnails) : null;
        
        return [
            'type' => 'video',
            'id' => $parsed['id'],
            'title' => $data['name'] ?? '',
            'description' => $data['description'] ?? '',
            'thumbnail_url' => $largest['link'] ?? '',
            'thumbnail_width' => $largest['width'] ?? 0,
            'thumbnail_height' => $largest['height'] ?? 0,
            'duration' => $data['duration'] ?? 0,
            'player_url' => $parsed['player_url'],
            'embed_code' => $parsed['embed_code']
        ];
    }
    
    /**
     * Check if URL is a live event
     */
    public static function is_live_event($vimeo_url) {
        $parsed = self::parse_vimeo_url($vimeo_url);
        return $parsed['is_valid'] && $parsed['type'] === 'live_event';
    }
}
?>
