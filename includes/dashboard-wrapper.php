<?php
/**
 * kosubmit portal lite - Dashboard Wrapper
 * Version: 12.1.9 (Compliant)
 * Determines which dashboard view to load based on the logged-in user's role.
 */

// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

// Load dashboard view files
require_once KOPOR_PATH . 'includes/dashboards/admin.php';
require_once KOPOR_PATH . 'includes/dashboards/staff.php';
require_once KOPOR_PATH . 'includes/dashboards/client.php';

/**
 * Handles routing to the correct dashboard based on user role.
 * This function is executed via the [kopor_portal] shortcode.
 *
 * @return string HTML output of the appropriate dashboard or entry detail page.
 */
function kopor_load_dashboard_wrapper() {

    // 🛑 CRITICAL CACHE PREVENTION: Tell caching plugins and browsers to ignore this page
    if (!defined('DONOTCACHEPAGE')) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
    
    // 🛑 CRITICAL CHECK: Forminator Dependency
    if (!function_exists('kopor_is_forminator_active') || !kopor_is_forminator_active()) {
        $admin_email = get_option('admin_email');
        
        return '<div class="kopor-portal-unavailable" style="padding: 40px; text-align: center; background: #fff; border: 1px solid #e5e5e5; border-radius: 8px; margin: 30px 0; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">' .
            '<h3 style="margin-top: 0; color: #333; font-size: 20px;">' . esc_html__('Portal Unavailable', 'kosubmit-portal-lite') . '</h3>' .
            '<p style="font-size: 16px; color: #555; margin-bottom: 20px;">' . 
            esc_html__('The portal is not available right now.', 'kosubmit-portal-lite') . 
            '</p>' .
            '<p style="color: #666; font-size: 14px;">' . 
            sprintf(
                /* translators: %s: Admin email link */
                esc_html__('Please contact the administrator: %s', 'kosubmit-portal-lite'),
                '<a href="mailto:' . esc_attr($admin_email) . '" style="color: #0073aa; font-weight: 600; text-decoration: none;">' . esc_html($admin_email) . '</a>'
            ) .
            '</p>' .
            '</div>';
    }
    
    // Check 1: User Logged In
    if (!is_user_logged_in()) {
    
        // Fetch values without forcing defaults
        $login_url = get_option('kopor_login_url', '');
        $signup_url = get_option('kopor_signup_url', '');
        
        ob_start();
        ?>
        <div class="kopor-login-wrapper" style="text-align: center; padding: 50px 20px;">
            <div class="kopor-login-card" style="max-width: 400px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-top: 4px solid var(--kopor-primary-accent, #c7ae6a);">
                <h2 style="margin-top: 0; margin-bottom: 20px; color: #333;"><?php esc_html_e('Access Required', 'kosubmit-portal-lite'); ?></h2>
                <p style="margin-bottom: 30px; color: #666; font-size: 16px;"><?php esc_html_e('Please log in to view the portal.', 'kosubmit-portal-lite'); ?></p>
                
                <div class="kopor-login-actions" style="display: flex; flex-direction: column; gap: 15px; align-items: center;">
                    
                    <?php if (!empty($login_url)) : ?>
                        <a href="<?php echo esc_url($login_url); ?>" class="kopor-btn kopor-btn-primary kopor-login-btn" style="
                            background-color: var(--kopor-primary-accent, #c7ae6a); 
                            border-color: var(--kopor-primary-accent, #c7ae6a); 
                            padding: 10px 25px; 
                            height: auto; 
                            font-size: 16px;
                            text-decoration: none;
                            display: inline-block;
                            width: 100%;
                            box-sizing: border-box;
                        ">
                            <?php esc_html_e('Log In', 'kosubmit-portal-lite'); ?>
                        </a>
                    <?php else : ?>
                        <p style="font-size: 14px; color: #888; margin: 0; padding: 10px; background: #f9f9f9; border-radius: 4px; width: 100%; box-sizing: border-box;">
                            <?php esc_html_e('Login is currently disabled.', 'kosubmit-portal-lite'); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($signup_url)) : ?>
                        <a href="<?php echo esc_url($signup_url); ?>" class="kopor-btn kopor-btn-secondary" style="
                            padding: 10px 25px; 
                            height: auto; 
                            font-size: 16px;
                            text-decoration: none;
                            display: inline-block;
                            width: 100%;
                            box-sizing: border-box;
                        ">
                            <?php esc_html_e('Sign Up', 'kosubmit-portal-lite'); ?>
                        </a>
                    <?php else : ?>
                         <p style="font-size: 14px; color: #888; margin: 0; padding: 10px; background: #f9f9f9; border-radius: 4px; width: 100%; box-sizing: border-box;">
                            <?php esc_html_e('Sign-Up is currently disabled.', 'kosubmit-portal-lite'); ?>
                        </p>
                    <?php endif; ?>
                    
                </div>

                <?php 
                // Display a clean text line at the bottom if any access is disabled
                if (empty($login_url) || empty($signup_url)) : 
                ?>
                    <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #eaeaea;">
                        <p style="font-size: 14px; color: #888; margin: 0;">
                            <?php esc_html_e('Need help? Please contact the site administrator.', 'kosubmit-portal-lite'); ?>
                        </p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    $current_user = wp_get_current_user();
    $user_roles = (array) $current_user->roles;
    
    $portal_roles = function_exists('kopor_get_portal_roles') ? kopor_get_portal_roles() : ['admin' => 'administrator', 'staff' => 'editor', 'client' => 'subscriber'];

    // Priority 1: Admin View (Highest access)
    if (current_user_can('manage_options') || in_array($portal_roles['admin'], $user_roles)) {
        return kopor_admin_dashboard_view();
    }
    
    // Priority 2: Staff View
    if (in_array($portal_roles['staff'], $user_roles)) {
        return kopor_staff_dashboard_view();
    }
    
    // Priority 3: Client View (Lowest access)
    if (in_array($portal_roles['client'], $user_roles)) {
        return kopor_client_dashboard_view();
    }
    
    // Fallback: Unknown Role
    return '<p>' . esc_html__('Access Denied. Your account does not have permission to view this portal.', 'kosubmit-portal-lite') . '</p>';
}