<?php
// includes/class-ovp-import.php
// Video Import System for Opera Video Plugin

class OVP_Import_System {
    
    public function __construct() {
        add_action('admin_menu', [$this, 'add_import_page']);
        add_action('wp_ajax_ovp_process_import', [$this, 'process_import']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
    }
    
    public function add_import_page() {
        add_submenu_page(
            'edit.php?post_type=video',
            'Import Videos',
            'Import Videos',
            'manage_options',
            'ovp-import',
            [$this, 'import_page']
        );
    }
    
    public function enqueue_scripts($hook) {
        if ($hook === 'video_page_ovp-import') {
            wp_enqueue_script('ovp-import', plugin_dir_url(dirname(__FILE__)) . 'assets/js/import.js', ['jquery'], '1.0', true);
            wp_localize_script('ovp-import', 'ovp_import', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ovp_import_nonce')
            ]);
        }
    }
    
    public function import_page() {
        ?>
        <div class="wrap">
            <h1>Import Videos</h1>
            
            <div class="ovp-import-container">
                <div class="ovp-import-section">
                    <h2>CSV Upload</h2>
                    <p>Upload a CSV file with your video data. The system will automatically create productions if they don't exist.</p>
                    
                    <form id="ovp-import-form" enctype="multipart/form-data">
                        <table class="form-table">
                            <tr>
                                <th><label for="auto_fetch_metadata">Auto-Fetch Metadata:</label></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="auto_fetch_metadata" name="auto_fetch_metadata" value="1" checked>
                                        Automatically fetch title, thumbnail, and duration from Vimeo API
                                    </label>
                                    <p class="description">Requires Vimeo API token in settings. CSV data overrides auto-fetched data.</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="csv_file">CSV File:</label></th>
                                <td>
                                    <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                                    <p class="description">Select your CSV file with video data</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="update_existing">Update Existing:</label></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="update_existing" name="update_existing" value="1">
                                        Update existing videos if they already exist (match by Vimeo URL)
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="default_status">Default Status:</label></th>
                                <td>
                                    <select id="default_status" name="default_status">
                                        <option value="publish">Published</option>
                                        <option value="draft" selected>Draft</option>
                                        <option value="private">Private</option>
                                    </select>
                                    <p class="description">Status for imported videos</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="default_access">Default Access:</label></th>
                                <td>
                                    <select id="default_access" name="default_access">
                                        <option value="public">Public (Everyone)</option>
                                        <option value="free">Free (Logged In)</option>
                                        <option value="paid" selected>Paid Members</option>
                                        <option value="premium">Premium Members</option>
                                        <option value="admin">Admin Only</option>
                                    </select>
                                    <p class="description">Default access level (can be overridden in CSV)</p>
                                </td>
                            </tr>
                        </table>
                        
                        <p class="submit">
                            <button type="submit" class="button-primary">Import Videos</button>
                        </p>
                    </form>
                </div>
                
                <div class="ovp-import-section">
                    <h2>CSV Format Guide</h2>
                    <p>Your CSV should include the following columns (column names must match exactly):</p>
                    
                    <h3>Required Columns:</h3>
                    <ul>
                        <li><code>vimeo_url</code> - Full Vimeo URL (supports both videos and live events)</li>
                        <li><code>title</code> - Video title (optional if auto-fetch is enabled)</li>
                    </ul>
                    
                    <h3>Optional Columns:</h3>
                    <ul>
                        <li><code>production</code> - Production name (will be created if doesn't exist)</li>
                        <li><code>description</code> - Video description/content</li>
                        <li><code>excerpt</code> - Short excerpt</li>
                        <li><code>categories</code> - Comma-separated categories (e.g., "LiveStream,Extras")</li>
                        <li><code>access_level</code> - public, free, paid, premium, or admin</li>
                        <li><code>thumbnail_url</code> - Direct URL to thumbnail image (auto-fetched if blank)</li>
                        <li><code>duration</code> - Duration in seconds (auto-fetched if blank)</li>
                        <li><code>status</code> - publish, draft, or private</li>
                        <li><code>preview_enabled</code> - 1 for yes, 0 for no</li>
                        <li><code>preview_duration</code> - Preview duration in seconds</li>
                    </ul>
                    
                    <h3>Supported URL Formats:</h3>
                    <ul>
                        <li>✅ Regular videos: <code>https://vimeo.com/123456789</code></li>
                        <li>✅ Live events: <code>https://vimeo.com/event/5677727</code></li>
                        <li>✅ Private videos: <code>https://vimeo.com/123456789/abc123</code></li>
                    </ul>
                    
                    <h3>Auto-Fetch Feature:</h3>
                    <p><strong>When auto-fetch is enabled:</strong></p>
                    <ul>
                        <li>✅ <strong>Title</strong> auto-fetched if not provided in CSV</li>
                        <li>✅ <strong>Thumbnail URL</strong> auto-fetched if not provided</li>
                        <li>✅ <strong>Duration</strong> auto-fetched if not provided</li>
                        <li>✅ <strong>Description</strong> auto-fetched if not provided</li>
                        <li>✅ <strong>CSV data always takes priority</strong> over auto-fetched data</li>
                        <li>✅ <strong>Original Vimeo title stored</strong> for reference</li>
                    </ul>
                    
                    <h3>Minimal CSV Example (with auto-fetch):</h3>
                    <textarea readonly rows="4" style="width: 100%; font-family: monospace; font-size: 12px;">vimeo_url,production,access_level
"https://vimeo.com/123456789","Fiddler on the Roof","paid"
"https://vimeo.com/event/5677727","Live Performance","premium"</textarea>
                    
                    <h3>Full CSV Example:</h3>
                    <textarea readonly rows="8" style="width: 100%; font-family: monospace; font-size: 12px;">title,vimeo_url,production,description,categories,access_level,duration
"Fiddler Scene 1","https://vimeo.com/123456789","Fiddler on the Roof","Opening scene of our production","LiveStream,Archive","paid",1800
"Behind the Scenes: Costume Design","https://vimeo.com/987654321","Fiddler on the Roof","Costume design process","Extras","free",600
"Carmen Act I","https://vimeo.com/555666777","Carmen","First act performance","LiveStream","premium",2400</textarea>
                    
                    <p><a href="<?php echo plugin_dir_url(dirname(__FILE__)) . 'sample-import.csv'; ?>" class="button" download>Download Sample CSV</a></p>
                </div>
            </div>
            
            <div id="import-progress" style="display: none;">
                <h3>Import Progress</h3>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%"></div>
                </div>
                <p class="progress-text">Starting import...</p>
                <div id="import-log"></div>
            </div>
            
            <div id="import-results" style="display: none;">
                <h3>Import Results</h3>
                <div id="results-summary"></div>
                <div id="results-details"></div>
            </div>
        </div>
        
        <style>
        .ovp-import-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 1rem;
        }
        
        .ovp-import-section {
            background: #fff;
            padding: 1.5rem;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
        }
        
        .ovp-import-section h2 {
            margin-top: 0;
            color: #23282d;
        }
        
        .ovp-import-section ul {
            margin-left: 1.5rem;
        }
        
        .ovp-import-section code {
            background: #f1f1f1;
            padding: 2px 4px;
            border-radius: 2px;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #f1f1f1;
            border-radius: 10px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: #0073aa;
            transition: width 0.3s ease;
        }
        
        #import-log {
            max-height: 300px;
            overflow-y: auto;
            background: #f9f9f9;
            padding: 1rem;
            border: 1px solid #ddd;
            margin-top: 1rem;
        }
        
        .log-entry {
            margin: 0.25rem 0;
            padding: 0.25rem;
        }
        
        .log-success { color: #46b450; }
        .log-error { color: #dc3232; }
        .log-warning { color: #ffb900; }
        .log-info { color: #0073aa; }
        
        @media (max-width: 768px) {
            .ovp-import-container {
                grid-template-columns: 1fr;
            }
        }
        </style>
        <?php
    }
    
    public function process_import() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ovp_import_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        // Validate file upload
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('No file uploaded or upload error');
        }
        
        $csv_file = $_FILES['csv_file']['tmp_name'];
        $update_existing = !empty($_POST['update_existing']);
        $default_status = sanitize_text_field($_POST['default_status'] ?? 'draft');
        $default_access = sanitize_text_field($_POST['default_access'] ?? 'paid');
        $auto_fetch_metadata = isset($_POST['auto_fetch_metadata']) && $_POST['auto_fetch_metadata'] === '1';
        
        // Debug: Log what we received
        error_log('OVP: Raw POST data: ' . print_r($_POST, true));
        error_log('OVP: Received auto_fetch_metadata value: ' . ($_POST['auto_fetch_metadata'] ?? 'NOT SET'));
        error_log('OVP: Final auto_fetch_metadata boolean: ' . ($auto_fetch_metadata ? 'TRUE' : 'FALSE'));
        
        // Process CSV
        try {
            $result = $this->process_csv_file($csv_file, [
                'update_existing' => $update_existing,
                'default_status' => $default_status,
                'default_access' => $default_access,
                'auto_fetch_metadata' => $auto_fetch_metadata
            ]);
            
            if ($result['success']) {
                wp_send_json_success($result);
            } else {
                wp_send_json_error($result['message'], $result);
            }
        } catch (Exception $e) {
            error_log('OVP Import Exception: ' . $e->getMessage());
            wp_send_json_error('Import failed: ' . $e->getMessage());
        }
    }
    
    /**
     * IMPROVED CSV PROCESSING
     * Handles multi-line fields, encoding issues, and empty rows
     */
    private function process_csv_file($csv_file, $options) {
        $results = [
            'success' => true,
            'total_rows' => 0,
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
            'productions_created' => 0,
            'log' => [],
            'details' => []
        ];
        
        // Read entire file contents
        $csv_content = @file_get_contents($csv_file);
        if ($csv_content === false) {
            return ['success' => false, 'message' => 'Cannot read CSV file'];
        }
        
        // Remove BOM if present (Excel adds this)
        $csv_content = preg_replace('/^\xEF\xBB\xBF/', '', $csv_content);
        
        // Detect and convert encoding (Excel often exports as Windows-1252)
        $encoding = mb_detect_encoding($csv_content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
        if ($encoding && $encoding !== 'UTF-8') {
            error_log("OVP: Converting from {$encoding} to UTF-8");
            $csv_content = mb_convert_encoding($csv_content, 'UTF-8', $encoding);
        }
        
        // Parse CSV properly using fgetcsv (handles multi-line fields correctly)
        $lines = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csv_content);
        rewind($handle);
        
        while (($row = fgetcsv($handle)) !== false) {
            $lines[] = $row;
        }
        fclose($handle);
        
        if (empty($lines) || count($lines) < 2) {
            return ['success' => false, 'message' => 'CSV file must have headers and at least one data row'];
        }
        
        // Debug: Log the options being passed
        error_log('OVP Import Options: ' . print_r($options, true));
        
        // Get headers and normalize
        $headers = array_shift($lines);
        $headers = array_map('trim', $headers);
        $headers = array_map('strtolower', $headers); // Case-insensitive matching
        
        // Validate required columns
        $required_columns = ['vimeo_url'];
        
        // If auto-fetch is disabled, title is also required
        if (!$options['auto_fetch_metadata']) {
            $required_columns[] = 'title';
            error_log('OVP: Auto-fetch disabled, requiring title column');
        } else {
            error_log('OVP: Auto-fetch enabled, title column optional');
        }
        
        foreach ($required_columns as $required) {
            if (!in_array($required, $headers)) {
                $message = "Missing required column: {$required}";
                if ($required === 'title' && !$options['auto_fetch_metadata']) {
                    $message .= " (auto-fetch is disabled - check the box or add title column)";
                }
                error_log('OVP Import Error: ' . $message);
                return ['success' => false, 'message' => $message];
            }
        }
        
        // Filter out completely empty rows FIRST
        $non_empty_lines = array_filter($lines, function($row) {
            return !empty(array_filter($row, function($cell) {
                return $cell !== '' && $cell !== null;
            }));
        });
        
        $results['total_rows'] = count($non_empty_lines);
        $results['log'][] = ['type' => 'info', 'message' => "Found {$results['total_rows']} rows to process"];
        
        // Process each row
        $row_number = 2; // Start at 2 (after header row)
        foreach ($lines as $row_index => $row) {
            // Skip completely empty rows
            if (empty(array_filter($row, function($cell) { return $cell !== '' && $cell !== null; }))) {
                $results['skipped']++;
                $row_number++;
                continue;
            }
            
            // Handle column count mismatch (Excel adds trailing commas)
            if (count($row) > count($headers)) {
                $row = array_slice($row, 0, count($headers));
            }
            
            // Pad row if it's shorter than headers
            $row = array_pad($row, count($headers), '');
            
            // Create associative array from row data
            $data = array_combine($headers, $row);
            if ($data === false) {
                $results['errors']++;
                $results['log'][] = [
                    'type' => 'error',
                    'message' => "Row {$row_number}: Invalid row structure (column count mismatch)"
                ];
                $row_number++;
                continue;
            }
            
            $data = array_map('trim', $data);
            
            // Process this row
            $row_result = $this->process_single_video($data, $options);
            
            $results['processed']++;
            
            if ($row_result['success']) {
                if ($row_result['action'] === 'created') {
                    $results['created']++;
                } elseif ($row_result['action'] === 'updated') {
                    $results['updated']++;
                }
                
                if ($row_result['production_created']) {
                    $results['productions_created']++;
                }
                
                $results['log'][] = [
                    'type' => 'success',
                    'message' => "Row {$row_number}: {$row_result['message']}"
                ];
            } else {
                $results['errors']++;
                $results['log'][] = [
                    'type' => 'error',
                    'message' => "Row {$row_number}: {$row_result['message']}"
                ];
            }
            
            $results['details'][] = [
                'row' => $row_number,
                'title' => $data['title'] ?? '',
                'result' => $row_result
            ];
            
            $row_number++;
        }
        
        $results['log'][] = [
            'type' => 'info',
            'message' => "Import completed: {$results['created']} created, {$results['updated']} updated, {$results['skipped']} skipped, {$results['errors']} errors"
        ];
        
        return $results;
    }
    
    private function process_single_video($data, $options) {
        $result = ['success' => false, 'action' => '', 'production_created' => false, 'message' => ''];
        
        // Validate required fields
        if (empty($data['vimeo_url'])) {
            $result['message'] = 'Missing Vimeo URL';
            return $result;
        }
        
        // Only require title if auto-fetch is disabled
        if (empty($data['title']) && !$options['auto_fetch_metadata']) {
            $result['message'] = 'Missing title (auto-fetch is disabled)';
            return $result;
        }
        
        // Use centralized Vimeo URL parsing (supports both videos and events!)
        $parsed_url = OVP_Vimeo_Utility::parse_vimeo_url($data['vimeo_url']);
        if (!$parsed_url['is_valid']) {
            $result['message'] = $parsed_url['error'] ?? 'Invalid Vimeo URL format';
            return $result;
        }
        
        $vimeo_id = $parsed_url['id'];
        $video_type = $parsed_url['type'];
        
        // Auto-fetch data using centralized utility
        $auto_fetched_data = null;
        if ($options['auto_fetch_metadata']) {
            $auto_fetched_data = OVP_Vimeo_Utility::fetch_metadata($data['vimeo_url']);
        }
        
        // Use provided data first, fall back to auto-fetched, then defaults
        $final_title = '';
        if (!empty($data['title'])) {
            $final_title = $data['title'];
            error_log('OVP: Using CSV title: ' . $final_title);
        } elseif ($auto_fetched_data && !empty($auto_fetched_data['title'])) {
            $final_title = $auto_fetched_data['title'];
            error_log('OVP: Using auto-fetched title: ' . $final_title);
        } else {
            // Fallback title indicates video type
            $final_title = ($video_type === 'live_event' ? 'Live Event ' : 'Video ') . $vimeo_id;
            error_log('OVP: Using fallback title: ' . $final_title);
        }
        
        $final_thumbnail = !empty($data['thumbnail_url']) ? $data['thumbnail_url'] : 
                          ($auto_fetched_data['thumbnail_url'] ?? '');
        
        $final_duration = !empty($data['duration']) ? intval($data['duration']) : 
                         (isset($auto_fetched_data['duration']) ? intval($auto_fetched_data['duration']) : 0);
        
        $final_description = !empty($data['description']) ? $data['description'] : 
                            ($auto_fetched_data['description'] ?? '');
        
        // If we auto-fetched a title but user provided one, store both
        $original_vimeo_title = (isset($auto_fetched_data['title']) ? $auto_fetched_data['title'] : '');
        
        // Check if video already exists (by Vimeo URL)
        $existing_posts = get_posts([
            'post_type' => 'video',
            'meta_key' => '_ovp_vimeo_url',
            'meta_value' => $data['vimeo_url'],
            'numberposts' => 1,
            'post_status' => 'any'
        ]);
        
        $existing_post = !empty($existing_posts) ? $existing_posts[0] : null;
        
        if ($existing_post && !$options['update_existing']) {
            $result['message'] = 'Video already exists (skipped)';
            return $result;
        }
        
        // Handle production
        $production_id = null;
        if (!empty($data['production'])) {
            $production_result = $this->get_or_create_production($data['production']);
            $production_id = $production_result['id'];
            if ($production_result['created']) {
                $result['production_created'] = true;
            }
        }
        
        // Validate access level from CSV, fall back to default
        $access_level = $data['access_level'] ?? $options['default_access'];
        $allowed_levels = ['public', 'free', 'paid', 'premium', 'admin'];
        if (!in_array($access_level, $allowed_levels)) {
            $access_level = 'free'; // Safe default fallback
        }
        
        // Prepare video data
        $video_data = [
            'post_title' => sanitize_text_field($final_title),
            'post_content' => wp_kses_post($final_description),
            'post_excerpt' => sanitize_text_field($data['excerpt'] ?? ''),
            'post_type' => 'video',
            'post_status' => $data['status'] ?? $options['default_status'],
            'meta_input' => [
                '_ovp_vimeo_url' => esc_url_raw($data['vimeo_url']),
                '_ovp_vimeo_id' => $vimeo_id,
                '_ovp_access_level' => $access_level,
                '_ovp_video_title' => sanitize_text_field($final_title),
                '_ovp_video_duration' => $final_duration,
                '_ovp_video_thumbnail' => esc_url_raw($final_thumbnail),
                '_ovp_preview_enabled' => !empty($data['preview_enabled']) ? 1 : 0,
                '_ovp_preview_duration' => intval($data['preview_duration'] ?? 60),
                '_ovp_original_vimeo_title' => sanitize_text_field($original_vimeo_title),
                '_ovp_auto_fetched' => $auto_fetched_data ? 1 : 0,
                '_ovp_vimeo_video_type' => $video_type,
                '_ovp_vimeo_player_url' => $parsed_url['player_url'],
            ]
        ];
        
        if ($production_id) {
            $video_data['meta_input']['_ovp_production_id'] = $production_id;
        }
        
        // Use proper embed code from centralized utility
        if (empty($data['oembed_html'])) {
            $video_data['meta_input']['_ovp_oembed_html'] = $parsed_url['embed_code'];
        } else {
            $video_data['meta_input']['_ovp_oembed_html'] = $data['oembed_html'];
        }
        
        // Create or update video
        if ($existing_post) {
            $video_data['ID'] = $existing_post->ID;
            $post_id = wp_update_post($video_data);
            $result['action'] = 'updated';
        } else {
            $post_id = wp_insert_post($video_data);
            $result['action'] = 'created';
        }
        
        if (is_wp_error($post_id)) {
            $result['message'] = 'Failed to save video: ' . $post_id->get_error_message();
            return $result;
        }
        
        // Handle categories
        if (!empty($data['categories'])) {
            $categories = array_map('trim', explode(',', $data['categories']));
            $category_ids = [];
            
            foreach ($categories as $category_name) {
                if (empty($category_name)) continue;
                
                $term = get_term_by('name', $category_name, 'video_category');
                if (!$term) {
                    $term_result = wp_insert_term($category_name, 'video_category');
                    if (!is_wp_error($term_result)) {
                        $category_ids[] = $term_result['term_id'];
                    }
                } else {
                    $category_ids[] = $term->term_id;
                }
            }
            
            if (!empty($category_ids)) {
                wp_set_post_terms($post_id, $category_ids, 'video_category');
            }
        }
        
        $result['success'] = true;
        $result['message'] = ucfirst($result['action']) . ' ' . ($video_type === 'live_event' ? 'live event' : 'video') . ': ' . $final_title;
        $result['post_id'] = $post_id;
        
        return $result;
    }
    
    private function get_or_create_production($production_name) {
        $production_name = trim($production_name);
        
        if (empty($production_name)) {
            return ['id' => null, 'created' => false];
        }
        
        // Try to find existing production
        $existing = get_posts([
            'post_type' => 'production',
            'title' => $production_name,
            'numberposts' => 1,
            'post_status' => 'any'
        ]);
        
        if (!empty($existing)) {
            return ['id' => $existing[0]->ID, 'created' => false];
        }
        
        // Create new production
        $production_data = [
            'post_title' => $production_name,
            'post_type' => 'production',
            'post_status' => 'publish'
        ];
        
        $production_id = wp_insert_post($production_data);
        
        if (is_wp_error($production_id)) {
            return ['id' => null, 'created' => false];
        }
        
        return ['id' => $production_id, 'created' => true];
    }
}

/**
 * Get thumbnail URL from Vimeo API for private videos
 * @deprecated Use OVP_Vimeo_Utility::fetch_metadata() instead
 */
function ovp_get_vimeo_thumbnail_via_api($vimeo_url) {
    // Check if we have a Vimeo API token in settings
    $vimeo_token = OVP_Settings::get_option('vimeo_api_token');
    
    if (empty($vimeo_token)) {
        return false; // No API token available
    }
    
    // Extract video ID from URL (handles private URLs with hashes)
    $matches = [];
    if (preg_match('/vimeo\.com\/(\d+)/', $vimeo_url, $matches)) {
        $video_id = $matches[1];
    } else {
        return false;
    }
    
    // Call Vimeo API to get video details
    $api_url = 'https://api.vimeo.com/videos/' . $video_id;
    
    $response = wp_remote_get($api_url, [
        'headers' => [
            'Authorization' => 'Bearer ' . $vimeo_token,
            'Content-Type' => 'application/json'
        ],
        'timeout' => 15
    ]);
    
    if (is_wp_error($response)) {
        return false;
    }
    
    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
        return false;
    }
    
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    
    if (isset($data['pictures']['sizes'])) {
        // Get the largest thumbnail available
        $thumbnails = $data['pictures']['sizes'];
        $largest = end($thumbnails); // Last one is usually largest
        
        return [
            'thumbnail_url' => $largest['link'],
            'width' => $largest['width'],
            'height' => $largest['height'],
            'title' => $data['name'] ?? '',
            'duration' => $data['duration'] ?? 0,
            'description' => $data['description'] ?? ''
        ];
    }
    
    return false;
}

// AJAX handler for single thumbnail testing
add_action('wp_ajax_ovp_get_single_thumbnail', function() {
    if (!wp_verify_nonce($_POST['nonce'], 'ovp_admin_nonce')) {
        wp_send_json_error('Security check failed');
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
    }
    
    $vimeo_url = esc_url_raw($_POST['vimeo_url']);
    if (empty($vimeo_url)) {
        wp_send_json_error('No URL provided');
    }
    
    $thumbnail_data = ovp_get_vimeo_thumbnail_via_api($vimeo_url);
    
    if ($thumbnail_data) {
        wp_send_json_success($thumbnail_data);
    } else {
        wp_send_json_error('Could not fetch thumbnail. Check API token and video permissions.');
    }
});

// Initialize the import system
new OVP_Import_System();
?>
