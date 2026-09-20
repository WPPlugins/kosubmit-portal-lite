<?php
/**
 * kosubmit portal lite - Core Settings
 * Version: 13.1.0 (Compliant)
 * Manages URLs, Page IDs, User Roles, and General Settings.
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || die; 

// ============================================
// LOAD DEPENDENCIES
// ============================================
if ( defined('KOPOR_PATH') ) {
    require_once KOPOR_PATH . 'includes/quick-guide.php';
}

function kopor_add_portal_settings_menu() {
    $is_pro = apply_filters('kopor_is_pro_active', false);
    $menu_title = $is_pro ? esc_html__('kosubmit portal pro', 'kosubmit-portal-lite') : esc_html__('kosubmit portal lite', 'kosubmit-portal-lite');
    $page_title = $is_pro ? esc_html__('kreativekabbage kosubmit portal pro', 'kosubmit-portal-lite') : esc_html__('kreativekabbage kosubmit portal lite', 'kosubmit-portal-lite');

    add_menu_page(
        $page_title, 
        $menu_title, 
        'manage_options',
        'kopor-portal-settings', 
        'kopor_render_settings_page', 
        'dashicons-clipboard',
        81
    );
    
    add_submenu_page(
        'kopor-portal-settings', 
        esc_html__('Core Settings', 'kosubmit-portal-lite'),
        esc_html__('Core Settings', 'kosubmit-portal-lite'),
        'manage_options',
        'kopor-portal-settings', 
        'kopor_render_settings_page'
    );
}
add_action('admin_menu', 'kopor_add_portal_settings_menu');

function kopor_add_quick_guide_menu_item() {
    add_submenu_page(
        'kopor-portal-settings', 
        esc_html__('Quick Guide', 'kosubmit-portal-lite'),
        esc_html__('Quick Guide', 'kosubmit-portal-lite'),
        'manage_options',
        'kopor-quick-guide', 
        'kopor_render_quick_guide_page' 
    );
}
add_action('admin_menu', 'kopor_add_quick_guide_menu_item', 100);

add_action('admin_init', 'kopor_handle_role_reset');
function kopor_handle_role_reset() {
    if (isset($_GET['action']) && sanitize_text_field(wp_unslash($_GET['action'])) === 'kopor_reset_roles' && isset($_GET['_wpnonce'])) {
        
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'kopor_reset_roles_action')) {
            wp_die(esc_html__('Security check failed', 'kosubmit-portal-lite'));
        }
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied', 'kosubmit-portal-lite'));
        }

        add_role('kopor_client', __('Portal Client', 'kosubmit-portal-lite'), [
            'read' => true, 'upload_files' => true
        ]);
        
        add_role('kopor_staff', __('Portal Staff', 'kosubmit-portal-lite'), [
            'read' => true, 'upload_files' => true, 'view_kopor_staff_dashboard' => true
        ]);
        
        add_role('kopor_portal_admin', __('Portal Admin', 'kosubmit-portal-lite'), [
            'read' => true, 'upload_files' => true, 'list_users' => true, 'create_users' => true, 
            'edit_users' => true, 'promote_users' => true, 'manage_kopor_portal' => true
        ]);

        update_option('kopor_role_client', 'kopor_client');
        update_option('kopor_role_staff', 'kopor_staff');
        update_option('kopor_role_admin', 'kopor_portal_admin');

        wp_safe_redirect(add_query_arg(['page' => 'kopor-portal-settings', 'kopor_roles_reset' => 'true'], admin_url('admin.php')));
        exit;
    }
}

add_action('init', 'kopor_apply_admin_bar_setting');
function kopor_apply_admin_bar_setting() {
    if (get_option('kopor_disable_admin_bar', 0)) {
        add_filter('show_admin_bar', function($show) {
            // Check if the current user has the WordPress 'administrator' role
            $user = wp_get_current_user();
            return in_array('administrator', (array) $user->roles); 
        });
    }
}

add_action('admin_init', function() {
    
    register_setting('kopor_portal_settings_group', 'kopor_login_url', ['sanitize_callback' => 'esc_url_raw', 'default' => wp_login_url()]);
    register_setting('kopor_portal_settings_group', 'kopor_signup_url', ['sanitize_callback' => 'esc_url_raw', 'default' => wp_registration_url()]);
    register_setting('kopor_portal_settings_group', 'kopor_portal_page_id', ['sanitize_callback' => 'absint']);

    register_setting('kopor_portal_settings_group', 'kopor_role_admin', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_role_staff', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_role_client', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_disable_admin_bar', ['sanitize_callback' => 'absint']);

    register_setting('kopor_portal_settings_group', 'kopor_profile_btn_label', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_profile_btn_url', ['sanitize_callback' => 'esc_url_raw']);
    register_setting('kopor_portal_settings_group', 'kopor_logout_btn_label', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_logout_btn_url', ['sanitize_callback' => 'esc_url_raw']);
    register_setting('kopor_portal_settings_group', 'kopor_client_extra_btn_label', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_portal_settings_group', 'kopor_client_extra_btn_url', ['sanitize_callback' => 'esc_url_raw']);

    add_settings_section('kopor_portal_general_section', esc_html__('General Portal Settings', 'kosubmit-portal-lite'), null, 'kopor-portal-settings');
    add_settings_section('kopor_portal_role_section', esc_html__('User Role Configuration', 'kosubmit-portal-lite'), 'kopor_render_role_section_description', 'kopor-portal-settings');
    add_settings_section('kopor_profile_buttons_section', esc_html__('Profile Sidebar Buttons', 'kosubmit-portal-lite'), function() { 
        echo '<p>' . esc_html__('Customize the buttons in the profile card. Profile and Logout buttons appear for all users. The Client-Only button only appears for clients.', 'kosubmit-portal-lite') . '</p>'; 
    }, 'kopor-portal-settings');

    add_settings_field('kopor_login_url', esc_html__('Custom Login URL', 'kosubmit-portal-lite'), 'kopor_render_login_url_field', 'kopor-portal-settings', 'kopor_portal_general_section');
    add_settings_field('kopor_signup_url', esc_html__('Custom Sign-Up URL', 'kosubmit-portal-lite'), 'kopor_render_signup_url_field', 'kopor-portal-settings', 'kopor_portal_general_section');
    add_settings_field('kopor_portal_page_id', esc_html__('Portal Page ID', 'kosubmit-portal-lite'), 'kopor_render_portal_page_id_field', 'kopor-portal-settings', 'kopor_portal_general_section');

    add_settings_field('kopor_role_admin', esc_html__('Admin Role Slug', 'kosubmit-portal-lite'), 'kopor_render_role_admin_field', 'kopor-portal-settings', 'kopor_portal_role_section');
    add_settings_field('kopor_role_staff', esc_html__('Staff Role Slug', 'kosubmit-portal-lite'), 'kopor_render_role_staff_field', 'kopor-portal-settings', 'kopor_portal_role_section');
    add_settings_field('kopor_role_client', esc_html__('Client Role Slug', 'kosubmit-portal-lite'), 'kopor_render_role_client_field', 'kopor-portal-settings', 'kopor_portal_role_section');
    add_settings_field('kopor_disable_admin_bar', esc_html__('Hide Admin Bar', 'kosubmit-portal-lite'), 'kopor_render_disable_admin_bar_field', 'kopor-portal-settings', 'kopor_portal_role_section');

    add_settings_field('kopor_profile_btn_label', esc_html__('Profile Button - Label', 'kosubmit-portal-lite'), 'kopor_render_profile_btn_label', 'kopor-portal-settings', 'kopor_profile_buttons_section');
    add_settings_field('kopor_profile_btn_url', esc_html__('Profile Button - URL', 'kosubmit-portal-lite'), 'kopor_render_profile_btn_url', 'kopor-portal-settings', 'kopor_profile_buttons_section');
    add_settings_field('kopor_logout_btn_label', esc_html__('Logout Button - Label', 'kosubmit-portal-lite'), 'kopor_render_logout_btn_label', 'kopor-portal-settings', 'kopor_profile_buttons_section');
    add_settings_field('kopor_logout_btn_url', esc_html__('Logout Button - URL', 'kosubmit-portal-lite'), 'kopor_render_logout_btn_url', 'kopor-portal-settings', 'kopor_profile_buttons_section');
    add_settings_field('kopor_client_extra_btn_label', esc_html__('Client-Only Button - Label', 'kosubmit-portal-lite'), 'kopor_render_client_extra_btn_label', 'kopor-portal-settings', 'kopor_profile_buttons_section');
    add_settings_field('kopor_client_extra_btn_url', esc_html__('Client-Only Button - URL', 'kosubmit-portal-lite'), 'kopor_render_client_extra_btn_url', 'kopor-portal-settings', 'kopor_profile_buttons_section');
});

function kopor_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    // 1. Dependency Missing Error State
    if (function_exists('kopor_is_forminator_active') && !kopor_is_forminator_active()) {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('kosubmit portal lite Settings', 'kosubmit-portal-lite'); ?></h1>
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
    
    // 2. Main Page Render (This is where the Pro check belongs!)
    $is_pro = apply_filters('kopor_is_pro_active', false);
    $header_title = $is_pro ? esc_html__('Core Settings', 'kosubmit-portal-lite') : esc_html__('Core Settings (Lite)', 'kosubmit-portal-lite');
    
    ?>
    <div class="wrap">
        <h1><?php echo esc_html($header_title); ?></h1>
        
        <?php 
        settings_errors();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $is_roles_reset = isset($_GET['kopor_roles_reset']) ? sanitize_text_field(wp_unslash($_GET['kopor_roles_reset'])) : '';

        if ($is_roles_reset === 'true'): ?>
            <div class="notice notice-success is-dismissible">
                <p><strong><?php esc_html_e('Success:', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Default user roles have been created and settings restored.', 'kosubmit-portal-lite'); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="options.php">
            
            <p style="margin-top: 20px;">
                <?php 
                printf(
                    /* translators: %s: URL to integrations page */
                    esc_html__('Configure the core portal settings. For Forminator-specific settings, visit %s.', 'kosubmit-portal-lite'),
                    '<a href="' . esc_url(admin_url('admin.php?page=kopor-integrations&tab=forminator')) . '">' . esc_html__('Integrations → Forminator', 'kosubmit-portal-lite') . '</a>'
                ); 
                ?>
            </p>

            <?php
            settings_fields('kopor_portal_settings_group');
            do_settings_sections('kopor-portal-settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

function kopor_render_login_url_field() {
    $value = get_option('kopor_login_url');
    echo '<input type="url" name="kopor_login_url" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://yourdomain.com/login/">';
    echo '<p class="description">' . esc_html__('Enter the full URL to your front-end login page including "https://". Leave blank for default (show login unavailable message) - Leaving blank will also disable document requests.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_signup_url_field() {
    $value = get_option('kopor_signup_url');
    echo '<input type="url" name="kopor_signup_url" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://yourdomain.com/sign-up/">';
    echo '<p class="description">' . esc_html__('Enter the full URL to your front-end sign-up page including "https://". Leave blank for default (show sign-up unavailable message) - Leaving blank will also disable document requests.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_portal_page_id_field() {
    $value = get_option('kopor_portal_page_id', 0);
    $display_value = $value ? $value : '';
    ?>
    <input type="text" 
           value="<?php echo esc_attr($display_value); ?>" 
           class="regular-text"
           placeholder="<?php esc_attr_e('Auto-detecting...', 'kosubmit-portal-lite'); ?>"
           readonly
           style="background-color: #f0f0f1; color: #8c8f94; cursor: not-allowed; border-color: #dcdcde;">
           
    <input type="hidden" name="kopor_portal_page_id" value="<?php echo esc_attr($value); ?>">
    
    <p class="description" style="margin-top: 8px;">
        <strong><?php esc_html_e('Auto-Populated Field', 'kosubmit-portal-lite'); ?></strong><br>
        <?php esc_html_e('This ID is automatically detected when you place the [kopor_portal] shortcode on a published page. It cannot be manually edited.', 'kosubmit-portal-lite'); ?>
    </p>
    
    <?php if ($value): ?>
        <p style="color: #00a32a; font-weight: 600; font-size: 13px; margin-top: 5px;">✓ <?php esc_html_e('Portal page detected successfully.', 'kosubmit-portal-lite'); ?></p>
    <?php else: ?>
        <p style="color: #d63638; font-size: 13px; margin-top: 5px;"><?php esc_html_e('Not detected yet. Add the [kopor_portal] shortcode to a page and publish it.', 'kosubmit-portal-lite'); ?></p>
    <?php endif; ?>
    <?php
}

function kopor_render_role_section_description() {
    $reset_url = wp_nonce_url(
        admin_url('admin.php?page=kopor-portal-settings&action=kopor_reset_roles'), 
        'kopor_reset_roles_action'
    );

    // DYNAMIC PLUGIN NAME
    $is_pro = apply_filters('kopor_is_pro_active', false);
    $plugin_name = $is_pro ? 'kosubmit portal pro' : 'kosubmit portal lite';

    echo '<div class="notice notice-info inline" style="margin: 10px 0; padding: 15px; border-left-color: #0073aa;">';
    echo '<p><strong>' . esc_html__('Default Roles (Auto-Created)', 'kosubmit-portal-lite') . '</strong></p>';
    
    // OUTPUT DYNAMIC NAME
    echo '<p>' . sprintf(esc_html__('%s automatically creates and uses these roles. You usually do NOT need to change these settings unless you are integrating with custom roles from another system. If you want to change these, make sure you use the "slug" and not the display name in the fields below.', 'kosubmit-portal-lite'), esc_html($plugin_name)) . '</p>';
    
    // NEW COMPLIANT ROLE ASSIGNMENT INSTRUCTION
    echo '<div style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; margin-top: 15px; border-radius: 4px;">';
    echo '<p><strong> ' . esc_html__('How to assign the Portal Client role automatically:', 'kosubmit-portal-lite') . '</strong></p>';
    echo '<p>' . esc_html__('To ensure new users can access the portal immediately upon registering, you can assign them the Client role in one of two ways:', 'kosubmit-portal-lite') . '</p>';
    echo '<ol style="margin-left: 20px; list-style: decimal;">';
    echo '<li>' . wp_kses_post( __('<strong>Using Forminator:</strong> If using a Forminator User Registration form, map the assigned role to "Portal Client" in the form\'s Registration settings.', 'kosubmit-portal-lite') ) . '</li>';
    echo '<li>' . wp_kses_post( __('<strong>Standard WordPress:</strong> Go to <em>Settings &rarr; General</em> in your WordPress dashboard and set the "New User Default Role" to "Portal Client".', 'kosubmit-portal-lite') ) . '</li>';
    echo '</ol>';
    echo '</div>';

    echo '<p style="margin-top: 15px;">';
    echo '<a href="' . esc_url($reset_url) . '" class="kopor-btn kopor-btn-secondary" onclick="return confirm(\'' . esc_js(__('Are you sure? This will recreate default roles and reset these fields to standard.', 'kosubmit-portal-lite')) . '\');">';
    echo '⟳ ' . esc_html__('Reset to Default Roles', 'kosubmit-portal-lite');
    echo '</a>';
    echo '</p>';
    
    echo '</div>';
}

function kopor_render_role_admin_field() {
    $value = get_option('kopor_role_admin', 'kopor_portal_admin');
    echo '<input type="text" name="kopor_role_admin" value="' . esc_attr($value) . '" class="regular-text" style="background-color: #f8f9fa; font-family: monospace;">';
    echo '<p class="description">' . esc_html__('The system "slug" for the Admin role. This is the internal database identifier (e.g., kopor_portal_admin), not the display name. Default display name is Portal Admin', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_role_staff_field() {
    $value = get_option('kopor_role_staff', 'kopor_staff');
    echo '<input type="text" name="kopor_role_staff" value="' . esc_attr($value) . '" class="regular-text" style="background-color: #f8f9fa; font-family: monospace;">';
    echo '<p class="description">' . esc_html__('The system "slug" for the Staff role. This is the internal database identifier (e.g., kopor_staff), not the display name. Default display name is Portal Staff', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_role_client_field() {
    $value = get_option('kopor_role_client', 'kopor_client');
    echo '<input type="text" name="kopor_role_client" value="' . esc_attr($value) . '" class="regular-text" style="background-color: #f8f9fa; font-family: monospace;">';
    echo '<p class="description">' . esc_html__('The system "slug" for the Client role. This is the internal database identifier (e.g., kopor_client), not the display name. Default display name is Portal Client', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_disable_admin_bar_field() {
    $value = get_option('kopor_disable_admin_bar', 0);
    echo '<label style="display: flex; align-items: center; gap: 8px;">';
    echo '<input type="checkbox" name="kopor_disable_admin_bar" value="1" ' . checked(1, $value, false) . ' />';
    echo esc_html__('Hide the WordPress admin bar for all portal users (including Portal Admins). Only true WordPress Administrators will see it.', 'kosubmit-portal-lite');
    echo '</label>';
}

function kopor_render_profile_btn_label() {
    $value = get_option('kopor_profile_btn_label', '');
    echo '<input type="text" name="kopor_profile_btn_label" value="' . esc_attr($value) . '" class="regular-text" placeholder="' . esc_attr__('e.g., My Account', 'kosubmit-portal-lite') . '">';
    echo '<p class="description">' . esc_html__('Shows for ALL users. Leave blank to use "Settings".', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_profile_btn_url() {
    $value = get_option('kopor_profile_btn_url', '');
    echo '<input type="url" name="kopor_profile_btn_url" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://example.com/my-account">';
    echo '<p class="description">' . esc_html__('Full URL including https://. Leave blank to use default behavior (Users will see a "Profile unavailable" modal.)', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_logout_btn_label() {
    $value = get_option('kopor_logout_btn_label', '');
    echo '<input type="text" name="kopor_logout_btn_label" value="' . esc_attr($value) . '" class="regular-text" placeholder="' . esc_attr__('e.g., Sign Out', 'kosubmit-portal-lite') . '">';
    echo '<p class="description">' . esc_html__('Shows for ALL users. Leave blank to use "Logout" (default).', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_logout_btn_url() {
    $value = get_option('kopor_logout_btn_url', '');
    echo '<input type="url" name="kopor_logout_btn_url" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://example.com/logout">';
    echo '<p class="description">' . esc_html__('Full URL including https://. Leave blank to use default behavior (logs the user out and seamlessly redirects them back to the portal).', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_client_extra_btn_label() {
    $value = get_option('kopor_client_extra_btn_label', '');
    echo '<input type="text" name="kopor_client_extra_btn_label" value="' . esc_attr($value) . '" class="regular-text" placeholder="' . esc_attr__('e.g., New Submission', 'kosubmit-portal-lite') . '">';
    echo '<p class="description"><strong>' . esc_html__('CLIENTS ONLY:', 'kosubmit-portal-lite') . '</strong> ' . esc_html__('This button only appears for client users. Leave blank to hide.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_client_extra_btn_url() {
    $value = get_option('kopor_client_extra_btn_url', '');
    echo '<input type="url" name="kopor_client_extra_btn_url" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://example.com/new-submission">';
    echo '<p class="description">' . esc_html__('Full URL including https://. Only shown to clients.', 'kosubmit-portal-lite') . '</p>';
}