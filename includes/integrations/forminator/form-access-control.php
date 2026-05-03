<?php
/**
 * kosubmit portal lite - Form Access Control
 * Version: 12.1.7 (Compliant)
 * Restricts access to the main form page for non-logged-in users.
 */

// Exit if accessed directly
defined('ABSPATH') || die;

add_action('template_redirect', 'kopor_protect_main_form_page');

function kopor_protect_main_form_page() {
    $main_form_page_id = get_option('kopor_main_form_page_id', 0);
    
    if (!$main_form_page_id) {
        return;
    }
    
    if (!is_page($main_form_page_id)) {
        return;
    }
    
    if (is_user_logged_in()) {
        return;
    }
    
    add_filter('the_content', 'kopor_replace_form_with_login_message');
    add_action('wp_enqueue_scripts', 'kopor_enqueue_access_control_styles', 20);
}

function kopor_enqueue_access_control_styles() {
    $main_form_page_id = get_option('kopor_main_form_page_id', 0);
    
    if (!$main_form_page_id || !is_page($main_form_page_id) || is_user_logged_in()) {
        return;
    }

    // FIXED: Register a reliable handle for our inline styles
    wp_register_style('kopor-access-style', false, array(), KOPOR_VERSION);
    wp_enqueue_style('kopor-access-style');

    $custom_css = "
        .kopor-login-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        .kopor-signup-button:hover {
            background: #e0e0e0 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        .kopor-login-button:active,
        .kopor-signup-button:active {
            transform: scale(0.98);
        }
    ";
    
    wp_add_inline_style('kopor-access-style', $custom_css);
}

function kopor_replace_form_with_login_message($content) {
    
    if (!is_main_query()) {
        return $content;
    }
    
    if (!is_singular('page')) {
        return $content;
    }
    
    remove_filter('the_content', 'kopor_replace_form_with_login_message');
    
    ob_start();
    ?>
    <div class="kopor-login-required" style="max-width: 600px; margin: 60px auto;">
        <div class="kopor-message-card" style="background: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 60px 40px; text-align: center; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);">
            <h2 style="font-size: 32px; margin-bottom: 20px; color: #2c3e50; margin-top: 0;">
                <?php esc_html_e('Access Required', 'kosubmit-portal-lite'); ?>
            </h2>
            <p style="font-size: 16px; color: #7f8c8d; margin-bottom: 30px; text-align: center;">
                <?php esc_html_e('Please log in to access the portal.', 'kosubmit-portal-lite'); ?>
            </p>
            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" 
                   class="kopor-login-button kopor-btn kopor-btn-primary" 
                   style="display: inline-block; font-size: 14px; padding: 10px 20px; border-radius: 6px; font-weight: 600; letter-spacing: 0.3px; background: linear-gradient(135deg, #c7ae6a 0%, #b59d5a 100%); color: #ffffff !important; text-decoration: none; transition: all 0.2s ease;">
                    <?php esc_html_e('Log In', 'kosubmit-portal-lite'); ?>
                </a>
                <?php if (get_option('users_can_register')): ?>
                <a href="<?php echo esc_url(wp_registration_url()); ?>" 
                   class="kopor-signup-button kopor-btn kopor-btn-secondary" 
                   style="display: inline-block; font-size: 14px; padding: 10px 20px; border-radius: 6px; font-weight: 600; letter-spacing: 0.3px; background: #f0f0f0; color: #333; border: 1px solid #ccc; text-decoration: none; transition: all 0.2s ease;">
                    <?php esc_html_e('Sign Up', 'kosubmit-portal-lite'); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}