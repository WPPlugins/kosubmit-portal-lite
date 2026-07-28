<?php
/**
 * kosubmit portal lite - Notification Settings
 * Admin settings page for managing email notifications
 * Version: 12.1.9 (Compliant)
 */

// Exit if accessed directly
defined('ABSPATH') || die;

add_action('admin_init', 'kopor_register_lite_notification_settings');
function kopor_register_lite_notification_settings() {
    register_setting('kopor_notification_settings_group', 'kopor_notifications_enabled', [
        'sanitize_callback' => 'absint',
        'default' => 1
    ]);
    
    add_settings_section(
        'kopor_notification_global_section',
        esc_html__('Global Notification Settings', 'kosubmit-portal-lite'),
        'kopor_notification_global_section_callback',
        'kopor-notification-settings'
    );
    
    add_settings_field(
        'kopor_notifications_enabled',
        esc_html__('Enable Automated Emails', 'kosubmit-portal-lite'),
        'kopor_render_notifications_enabled_field',
        'kopor-notification-settings',
        'kopor_notification_global_section'
    );
}

add_action('admin_init', 'kopor_initialize_lite_notification_defaults', 5);
function kopor_initialize_lite_notification_defaults() {
    $is_first_run = (get_option('kopor_notifications_enabled') === false);
    if ($is_first_run) {
        update_option('kopor_notifications_enabled', 1);
    }
}

add_action('admin_menu', 'kopor_add_lite_notification_settings_submenu', 11);
function kopor_add_lite_notification_settings_submenu() {
    add_submenu_page(
        'kopor-portal-settings',
        esc_html__('Notification Settings', 'kosubmit-portal-lite'),
        esc_html__('Notifications', 'kosubmit-portal-lite'),
        'manage_options',
        'kopor-notification-settings',
        'kopor_render_lite_notification_settings_page'
    );
}

function kopor_render_lite_notification_settings_page() {
    if (!current_user_can('manage_options')) return;
    
    if (function_exists('kopor_is_forminator_active') && !kopor_is_forminator_active()) {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Notification Settings', 'kosubmit-portal-lite'); ?></h1>
            <div class="notice notice-error inline" style="display:block; margin-top:20px; padding:20px; border-left-color:#dc3232;">
                <h3 style="margin-top:0; color:#dc3232;"><?php esc_html_e('Dependency Missing', 'kosubmit-portal-lite'); ?></h3>
                <p style="font-size:14px; margin-bottom:15px;">
                    <?php echo wp_kses_post( __('kreativekabbage kosubmit portal lite requires the <strong>Forminator</strong> plugin to be installed and active.', 'kosubmit-portal-lite') ); ?>
                </p>
                <a href="<?php echo esc_url(wp_nonce_url(self_admin_url('update.php?action=install-plugin&plugin=forminator'), 'install-plugin_forminator')); ?>" class="kopor-btn kopor-btn-primary">
                    <?php esc_html_e('Install/Activate Forminator', 'kosubmit-portal-lite'); ?>
                </a>
            </div>
        </div>
        <?php
        return;
    }
    
    ?>
    <div class="wrap" style="max-width: 1000px;">
        <h1><?php esc_html_e('Notification Settings (Lite)', 'kosubmit-portal-lite'); ?></h1>

        <div class="kopor-settings-wrapper">
            <p><?php esc_html_e('Control the automated email notifications sent to clients and staff.', 'kosubmit-portal-lite'); ?></p>
            
            <?php settings_errors(); ?>
            
            <form method="post" action="options.php" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px; margin-bottom: 30px;">
                <?php
                settings_fields('kopor_notification_settings_group');
                do_settings_sections('kopor-notification-settings');
                submit_button(esc_html__('Save Settings', 'kosubmit-portal-lite'));
                ?>
            </form>
        </div>
    </div>
    <?php
}

function kopor_notification_global_section_callback() {
    echo '<p>' . esc_html__('Master control for the automated email system.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_notifications_enabled_field() {
    $value = get_option('kopor_notifications_enabled', 1);
    ?>
    <label style="display: flex; align-items: center; gap: 10px;">
        <input type="checkbox" name="kopor_notifications_enabled" value="1" <?php checked($value, 1); ?>>
        <span style="font-weight: 600;"><?php esc_html_e('Send automated emails for status changes, document requests, and staff creation.', 'kosubmit-portal-lite'); ?></span>
    </label>
    <p class="description"><?php esc_html_e('Uncheck this to completely disable all outgoing notification emails.', 'kosubmit-portal-lite'); ?></p>
    <?php
}