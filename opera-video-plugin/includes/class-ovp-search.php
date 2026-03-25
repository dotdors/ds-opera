<?php
/**
 * Search Customization for Opera Video Plugin
 * Prioritizes productions in search results
 */

class OVP_Search {
    
    public function __construct() {
        add_action('pre_get_posts', [$this, 'prioritize_productions_in_search']);
    }
    
    /**
     * Prioritize productions first, then other post types in search results
     */
    public function prioritize_productions_in_search($query) {
        // Only modify main search queries on frontend
        if (is_admin() || !$query->is_search() || !$query->is_main_query()) {
            return;
        }
        
        // Set post types to search: productions first, then videos, then posts
        $query->set('post_type', ['production', 'video', 'post']);
        
        // Order by post type first (productions will appear first), then by relevance/title
        $query->set('orderby', ['post_type' => 'ASC', 'relevance' => 'DESC']);
    }
}

// Initialize
new OVP_Search();
