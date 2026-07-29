<?php
/**
 * kosubmit portal lite - Integrations Page Controller
 * Version: 12.2.2 (Compliant)
 * Handles the tabbed Integrations page with modular integration files
 */

// Exit if accessed directly
defined('ABSPATH') || die;

// ============================================
// LOAD ALL INTEGRATION FILES EARLY
// ============================================

function kopor_load_integration_file($path) {
    $safe_path = realpath($path);
    if ($safe_path && file_exists($safe_path) && strpos($safe_path, realpath(plugin_dir_path(__FILE__))) === 0) {
        require_once $safe_path;
    }
}

// Forminator Integration (Core Free Feature)
kopor_load_integration_file(plugin_dir_path(__FILE__) . 'integrations/forminator/forminator-integration.php');

// Request Integration (No settings, just content)
kopor_load_integration_file(plugin_dir_path(__FILE__) . 'integrations/request-integration/request-integration.php');

/**
 * Add Integrations submenu page under kreativekabbage kosubmit portal lite
 */
add_action('admin_menu', 'kopor_add_integrations_submenu', 11);

function kopor_add_integrations_submenu() {
    add_submenu_page(
        'kopor-portal-settings',
        esc_html__('Integrations', 'kosubmit-portal-lite'),
        esc_html__('Integrations', 'kosubmit-portal-lite'),
        'manage_options',
        'kopor-integrations',
        'kopor_render_integrations_page'
    );
}

/**
 * Render Integrations settings page with tabs
 */
function kopor_render_integrations_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (function_exists('kopor_is_forminator_active') && !kopor_is_forminator_active()) {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Integrations', 'kosubmit-portal-lite'); ?></h1>
            <div class="notice notice-error inline" style="display:block; margin-top:20px; padding:20px; border-left-color:#dc3232;">
                <h3 style="margin-top:0; color:#dc3232;"><?php esc_html_e('Dependency Missing', 'kosubmit-portal-lite'); ?></h3>
                <p style="font-size:14px; margin-bottom:15px;">
                    <?php echo wp_kses_post( __('kosubmit portal lite requires the <strong>Forminator</strong> plugin to be installed and active.', 'kosubmit-portal-lite') ); ?>
                </p>
                <a href="<?php echo esc_url(wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=forminator'), 'install-plugin_forminator')); ?>" class="kopor-btn kopor-btn-primary">
                    <?php esc_html_e('Install/Activate Forminator', 'kosubmit-portal-lite'); ?>
                </a>
            </div>
        </div>
        <?php
        return;
    }
    
    // COMPLIANCE FIX: Added wp_unslash to $_GET variable before sanitization
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'forminator';
    $base_url = admin_url('admin.php?page=kopor-integrations');
    
    ?>
    <div class="wrap">
        <h1>🔌 <?php esc_html_e('Integrations (Lite)', 'kosubmit-portal-lite'); ?></h1>
        <p><?php esc_html_e('Configure third-party integrations for your portal.', 'kosubmit-portal-lite'); ?></p>
        
        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url(add_query_arg('tab', 'forminator', $base_url)); ?>" 
               class="nav-tab <?php echo $current_tab === 'forminator' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Forminator', 'kosubmit-portal-lite'); ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('tab', 'request', $base_url)); ?>" 
               class="nav-tab <?php echo $current_tab === 'request' ? 'nav-tab-active' : ''; ?>">
                <?php esc_html_e('Request Integrations', 'kosubmit-portal-lite'); ?>
            </a>
        </h2>
        
        <div class="tab-content" style="margin-top: 20px;">
            <?php
            switch ($current_tab) {
                case 'request':
                    if (function_exists('kopor_render_request_tab')) {
                        kopor_render_request_tab();
                    } else {
                        echo '<div class="notice notice-error"><p>' . esc_html__('Request integration file not loaded.', 'kosubmit-portal-lite') . '</p></div>';
                    }
                    break;
                    
                case 'forminator':
                default:
                    if (function_exists('kopor_render_forminator_tab')) {
                        kopor_render_forminator_tab();
                    } else {
                        echo '<div class="notice notice-error"><p>' . esc_html__('Forminator integration file not loaded.', 'kosubmit-portal-lite') . '</p></div>';
                    }
            }
            ?>
        </div>
    </div>
    <?php
}