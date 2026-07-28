<?php
/**
 * kosubmit portal lite - Activation Handler
 * Version: 12.1.9
 * Handles plugin activation, dependency checks (Forminator required)
 * Automatically creates necessary User Roles (Client, Staff, Portal Admin)
 */

// Exit if accessed directly
defined('ABSPATH') || die;

/**
 * Plugin activation hook
 */
function kopor_activate_plugin() {
    
    // Create "Portal Client" Role
    add_role(
        'kopor_client',
        __('Portal Client', 'kosubmit-portal-lite'),
        array(
            'read'         => true,
            'upload_files' => true,
        )
    );

    // Create "Portal Staff" Role
    add_role(
        'kopor_staff',
        __('Portal Staff', 'kosubmit-portal-lite'),
        array(
            'read'         => true,
            'upload_files' => true,
            'view_kopor_staff_dashboard' => true, 
        )
    );

    // Create "Portal Admin" Role
    add_role(
        'kopor_portal_admin',
        __('Portal Admin', 'kosubmit-portal-lite'),
        array(
            'read'                     => true,
            'upload_files'             => true,
            'list_users'               => true,
            'create_users'             => true,
            'edit_users'               => true,
            'promote_users'            => true,
            'manage_options'           => false, 
            'manage_kopor_portal'    => true,  
        )
    );
    
    flush_rewrite_rules();
}

/**
 * Check if Forminator plugin is active
 */
function kopor_is_forminator_active() {
    if (class_exists('Forminator')) {
        return true;
    }
    
    if ( ! function_exists( 'is_plugin_active' ) ) {
        include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
    }

    return is_plugin_active('forminator/forminator.php');
}

/**
 * Show admin notice if Forminator is not installed
 */
add_action('admin_notices', 'kopor_forminator_dependency_notice');

function kopor_forminator_dependency_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    if (kopor_is_forminator_active()) {
        return;
    }
    
    $screen = get_current_screen();
    if ( $screen && (strpos($screen->id, 'kosubmit-portal-lite') !== false || strpos($screen->id, 'kopor-') !== false) ) {
        return;
    }
    
    $install_url = wp_nonce_url(
        self_admin_url('update.php?action=install-plugin&plugin=forminator'),
        'install-plugin_forminator'
    );
    
    ?>
    <div class="notice notice-error" style="border-left-color: #dc3232;">
        <h2 style="margin-top: 0.5em;"><?php esc_html_e('Forminator Plugin Required', 'kosubmit-portal-lite'); ?></h2>
        <p><?php echo wp_kses_post( __('<strong>kosubmit portal lite</strong> requires the <strong>Forminator</strong> plugin to function.', 'kosubmit-portal-lite') ); ?></p>
        
        <p><strong><?php esc_html_e('Why Forminator is Required:', 'kosubmit-portal-lite'); ?></strong></p>
        <ul style="list-style: disc; margin-left: 20px;">
            <li><?php esc_html_e('kosubmit portal lite manages client submissions created through Forminator forms', 'kosubmit-portal-lite'); ?></li>
            <li><?php esc_html_e('All workflow automation, dashboards, and integrations depend on Forminator', 'kosubmit-portal-lite'); ?></li>
            <li><?php esc_html_e('The plugin is built specifically for Forminator and won\'t work without it', 'kosubmit-portal-lite'); ?></li>
        </ul>
        
        <p style="margin-top: 15px;">
            <a href="<?php echo esc_url($install_url); ?>" class="kopor-btn kopor-btn-primary" style="margin-right: 10px;">
                <?php esc_html_e('📥 Install Forminator Now (Free)', 'kosubmit-portal-lite'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="button">
                <?php esc_html_e('Go to Plugins', 'kosubmit-portal-lite'); ?>
            </a>
            <a href="https://wordpress.org/plugins/forminator/" target="_blank" class="button" style="margin-left: 10px;">
                <?php esc_html_e('Learn About Forminator', 'kosubmit-portal-lite'); ?>
            </a>
        </p>
    </div>
    <?php
}

/**
 * Add Forminator requirement to kreativekabbage kosubmit portal lite menu pages
 */
add_action('admin_enqueue_scripts', 'kopor_add_forminator_requirement_notice');

function kopor_add_forminator_requirement_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    $screen = get_current_screen();
    if ( ! $screen ) {
        return;
    }
    
    if (strpos($screen->id, 'kosubmit-portal-lite') === false && strpos($screen->id, 'kopor-') === false) {
        return;
    }
    
    if (kopor_is_forminator_active()) {
        return;
    }
    
    if ( ! wp_script_is( 'kopor-admin-settings', 'enqueued' ) ) {
        wp_enqueue_script( 'kopor-admin-settings' );
    }

    // Register dummy handle for CSS to attach properly
    wp_register_style('kopor-admin-notice-css', false);
    wp_enqueue_style('kopor-admin-notice-css');

    $custom_css = "
        .kopor-forminator-required {
            background: #fff;
            border-left: 4px solid #dc3232;
            padding: 20px;
            margin: 20px 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .kopor-forminator-required h3 {
            margin-top: 0;
            color: #dc3232;
        }
    ";
    wp_add_inline_style('kopor-admin-notice-css', $custom_css);

    $plugins_url = esc_url(admin_url('plugins.php'));
    $install_url = esc_url(wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=forminator'), 'install-plugin_forminator'));
    
    $title_text = esc_html__('Forminator Plugin Not Found', 'kosubmit-portal-lite');
    $strong_text = esc_html__('This page requires Forminator to function.', 'kosubmit-portal-lite');
    $desc_text = esc_html__('kosubmit portal lite is built specifically for Forminator forms. Please install and activate Forminator to use these features.', 'kosubmit-portal-lite');
    $btn_plugins = esc_html__('Go to Plugins', 'kosubmit-portal-lite');
    $btn_install = esc_html__('Install Forminator', 'kosubmit-portal-lite');

    $custom_js = "
    jQuery(document).ready(function($) {
        var notice = `
            <div class=\"kopor-forminator-required\">
                <h3>{$title_text}</h3>
                <p><strong>{$strong_text}</strong></p>
                <p>{$desc_text}</p>
                <p>
                    <a href=\"{$plugins_url}\" class=\"kopor-btn kopor-btn-primary\">{$btn_plugins}</a>
                    <a href=\"{$install_url}\" class=\"button\">{$btn_install}</a>
                </p>
            </div>
        `;
        $('.wrap').prepend(notice);
    });
    ";
    wp_add_inline_script('kopor-admin-settings', $custom_js);
}

/**
 * Deactivation hook logic 
 */
function kopor_deactivate_plugin() {
    flush_rewrite_rules();
    delete_transient('kopor_forminator_missing_notice');
}