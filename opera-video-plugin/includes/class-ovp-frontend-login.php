<?php
/**
 * Frontend Login Functionality
 * File: includes/class-ovp-frontend-login.php
 */

class OVP_Frontend_Login {
    
    public function __construct() {
        // Register shortcode
        add_shortcode('ovp_login_form', [$this, 'render_login_form']);
        
        // Register AJAX handlers
        add_action('wp_ajax_nopriv_ovp_frontend_login', [$this, 'ajax_login']);
        add_action('wp_ajax_ovp_frontend_login', [$this, 'ajax_login']);
        
        // Enqueue scripts
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
    }
    
    /**
     * Enqueue frontend login scripts
     */
    public function enqueue_scripts() {
        if (is_singular(['video', 'production']) || is_page()) {
            wp_enqueue_script(
                'ovp-frontend-login',
                OVP_PLUGIN_URL . 'assets/js/frontend-login.js',
                ['jquery'],
                OVP_VERSION,
                true
            );
            
            wp_localize_script('ovp-frontend-login', 'ovpLogin', [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ovp_frontend_login_nonce')
            ]);
        }
    }
    
    /**
     * Render login form shortcode
     */
    public function render_login_form($atts) {
        $atts = shortcode_atts([
            'redirect' => '',
            'context' => 'standalone', // 'standalone', 'restricted_free', or 'restricted_paid'
            'access_level' => 'free' // Access level of the restricted content
        ], $atts);
        
        $is_logged_in = is_user_logged_in();
        $is_paid_member = false;
        
        if ($is_logged_in) {
            // Check if user has paid membership
            if (class_exists('OVP_Test_Mode')) {
                $is_paid_member = OVP_Test_Mode::user_has_paid_membership();
            }
        }
        
        ob_start();
        
        // STANDALONE PAGE CONTEXT
        if ($atts['context'] === 'standalone') {
            $config = ovp_get_standalone_login_message($is_logged_in, $is_paid_member);
            
            ?>
            <div class="ovp-standalone-login">
                <?php if ($config['show_thanks']): ?>
                    <!-- Paid Member Thank You -->
                    <div class="ovp-thank-you-message">
                        <h2><?php echo esc_html($config['title']); ?></h2>
                        <p><?php echo esc_html($config['message']); ?></p>
                        <p><a href="<?php echo wp_logout_url(get_permalink()); ?>" class="ovp-logout-link">Log Out</a></p>
                    </div>
                    
                <?php elseif ($config['show_upgrade']): ?>
                    <!-- Free Member Upgrade -->
                    <div class="ovp-upgrade-message">
                        <h2><?php echo esc_html($config['title']); ?></h2>
                        <p><?php echo esc_html($config['message']); ?></p>
                        <a href="#" class="ovp-btn ovp-btn-primary">Upgrade to All Access Pass</a>
                        <p><a href="<?php echo wp_logout_url(get_permalink()); ?>" class="ovp-logout-link">Log Out</a></p>
                    </div>
                    
                <?php elseif ($config['show_form']): ?>
                    <!-- Not Logged In - Show Form -->
                    <form class="ovp-login-form ovp-form" id="ovpFrontendLoginForm" method="post">
                        
                        <div class="ovp-form-group">
                            <label for="ovp_user_email" class="ovp-form-label">Email or Username</label>
                            <input 
                                type="text" 
                                id="ovp_user_email" 
                                name="user_email" 
                                class="ovp-form-input" 
                                placeholder="your@email.com or username"
                                required
                                autocomplete="username">
                        </div>
                        
                        <div class="ovp-form-group">
                            <label for="ovp_user_password" class="ovp-form-label">Password</label>
                            <input 
                                type="password" 
                                id="ovp_user_password" 
                                name="user_password" 
                                class="ovp-form-input" 
                                placeholder="••••••••"
                                required
                                autocomplete="current-password">
                        </div>
                        
                        <div class="ovp-form-check">
                            <input 
                                type="checkbox" 
                                id="ovp_remember_me" 
                                name="remember_me" 
                                value="1">
                            <label for="ovp_remember_me">Remember me</label>
                        </div>
                        
                        <div class="ovp-form-message" id="ovpLoginMessage"></div>
                        
                        <div class="ovp-form-actions">
                            <button type="submit" class="button ovp-btn-primary">Sign In</button>
                        </div>
                        
                        <input type="hidden" name="action" value="ovp_frontend_login">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ovp_frontend_login_nonce'); ?>">
                        <?php if (!empty($atts['redirect'])): ?>
                            <input type="hidden" name="redirect_to" value="<?php echo esc_url($atts['redirect']); ?>">
                        <?php endif; ?>
                    </form>
                    
                    <p class="ovp-signup-link">
                        Not a member? <a href="#">Sign up for a free account here.</a>
                    </p>
                <?php endif; ?>
            </div>
            <?php
            
        // RESTRICTED CONTENT CONTEXT
        } else {
            $has_access = true; // This should be passed in, but we'll assume false for restricted context
            $config = ovp_get_restricted_content_message($atts['access_level'], $is_logged_in, false);
            
            ?>
            <div class="ovp-restricted-login">
                <div class="ovp-access-message-full">
                    
                    <!-- Message content - hide when form opens -->
                    <div class="ovp-access-message-content">
                        <span class="ovp-lock-icon">&#128274;</span>
                        <h3><?php echo esc_html($config['title']); ?></h3>
                        <p><?php echo esc_html($config['message']); ?></p>
                    </div>
                    
                    <?php if ($config['show_signin'] || $config['show_subscribe'] || $config['show_upgrade']): ?>
                        <div class="ovp-access-buttons">
                            <?php if ($config['show_signin']): ?>
                                <!-- Sign In Form in Details -->
                                <details class="ovp-login-toggle" id="ovpLoginToggle">
                                    <summary class="ovp-btn ovp-btn-login ovp-signin-button">Sign In</summary>
                                    
                                    <form class="ovp-login-form ovp-form" id="ovpFrontendLoginForm" method="post">
                                        
                                        <div class="ovp-form-group">
                                            <label for="ovp_user_email" class="ovp-form-label">Email or Username</label>
                                            <input 
                                                type="text" 
                                                id="ovp_user_email" 
                                                name="user_email" 
                                                class="ovp-form-input" 
                                                placeholder="your@email.com or username"
                                                required
                                                autocomplete="username">
                                        </div>
                                        
                                        <div class="ovp-form-group">
                                            <label for="ovp_user_password" class="ovp-form-label">Password</label>
                                            <input 
                                                type="password" 
                                                id="ovp_user_password" 
                                                name="user_password" 
                                                class="ovp-form-input" 
                                                placeholder="••••••••"
                                                required
                                                autocomplete="current-password">
                                        </div>
                                        
                                        <div class="ovp-form-check">
                                            <input 
                                                type="checkbox" 
                                                id="ovp_remember_me" 
                                                name="remember_me" 
                                                value="1">
                                            <label for="ovp_remember_me">Remember me</label>
                                        </div>
                                        
                                        <div class="ovp-form-message" id="ovpLoginMessage"></div>
                                        
                                        <div class="ovp-form-actions">
                                            <button type="submit" class="button ovp-btn-primary">Sign In</button>
                                        </div>
                                        
                                        <input type="hidden" name="action" value="ovp_frontend_login">
                                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ovp_frontend_login_nonce'); ?>">
                                        <?php if (!empty($atts['redirect'])): ?>
                                            <input type="hidden" name="redirect_to" value="<?php echo esc_url($atts['redirect']); ?>">
                                        <?php endif; ?>
                                    </form>
                                </details>
                            <?php endif; ?>
                            
                            <?php if ($config['show_subscribe']): ?>
                                <p class="ovp-subscribe-link">
                                    <a href="#" class="ovp-subscribe-link-text">Get All Access Pass</a>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($config['show_upgrade']): ?>
                                <p class="ovp-subscribe-link">
                                    <a href="#" class="ovp-subscribe-link-text">Upgrade to All Access Pass</a>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <script>
                // Hide message content when login form opens
                document.addEventListener('DOMContentLoaded', function() {
                    const loginToggle = document.getElementById('ovpLoginToggle');
                    if (loginToggle) {
                        loginToggle.addEventListener('toggle', function() {
                            const messageContent = document.querySelector('.ovp-access-message-content');
                            if (messageContent) {
                                messageContent.style.display = this.open ? 'none' : 'block';
                            }
                        });
                    }
                });
                </script>
            </div>
            <?php
        }
        
        return ob_get_clean();
    }
    
    /**
     * AJAX login handler
     */
    public function ajax_login() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'ovp_frontend_login_nonce')) {
            wp_send_json_error([
                'message' => 'Security check failed. Please refresh the page and try again.'
            ]);
        }
        
        // Get form data
        $user_login = sanitize_text_field($_POST['user_email'] ?? '');
        $password = $_POST['user_password'] ?? '';
        $remember = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';
        
        // Validate inputs
        if (empty($user_login) || empty($password)) {
            wp_send_json_error([
                'message' => 'Please enter both email/username and password.'
            ]);
        }
        
        // Try to get user by email first, then by username
        $user = false;
        if (is_email($user_login)) {
            $user = get_user_by('email', $user_login);
        }
        
        // If not found by email, try username
        if (!$user) {
            $user = get_user_by('login', $user_login);
        }
        
        if (!$user) {
            wp_send_json_error([
                'message' => 'No account found with that email or username.'
            ]);
        }
        
        // Attempt login
        $credentials = [
            'user_login' => $user->user_login,
            'user_password' => $password,
            'remember' => $remember
        ];
        
        $user_login = wp_signon($credentials, is_ssl());
        
        if (is_wp_error($user_login)) {
            wp_send_json_error([
                'message' => 'Incorrect password. Please try again.'
            ]);
        }
        
        // Success! Determine redirect URL
        $redirect_to = !empty($_POST['redirect_to']) 
            ? esc_url_raw($_POST['redirect_to']) 
            : $_SERVER['HTTP_REFERER'] ?? home_url();
        
        wp_send_json_success([
            'message' => 'Login successful! Redirecting...',
            'redirect' => $redirect_to
        ]);
    }
}

// Initialize
new OVP_Frontend_Login();
