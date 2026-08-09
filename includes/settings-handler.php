<?php
/**
 * kosubmit portal lite - Settings & Core Helpers Handler
 * Version: 13.0.1 (Compliant)
 * Provides and manages default field mappings, roles, and UI helper functions.
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || die;

$kopor_client_meta_key = get_option('kopor_client_name_meta');
$kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta');
$kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');
$kopor_user_id_meta_key = get_option('kopor_user_id_meta');
$kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');

function kopor_get_default_field_mappings() {
    return [
        'kopor_client_name_meta'    => 'name-1',
        'kopor_user_id_meta'        => 'hidden-1',
        'kopor_user_email_meta'     => 'email-1',
        'kopor_assigned_staff_meta' => 'assigned_staff',
        
        'kopor_main_form_id' => '', 
        
        'kopor_submission_id_meta'  => 'hidden-2',
        'kopor_submitter_info_meta' => 'hidden-3',
        'kopor_submission_status_meta'    => 'submission_status',
        
        'kopor_upload_client_review_form_id' => '',
        'kopor_upload_final_form_id'         => '',
        'kopor_upload_client_docs_form_id'   => '',
        'kopor_request_docs_form_id'         => '',
        
        'kopor_role_admin'          => 'admin',
        'kopor_role_staff'          => 'staff',
        'kopor_role_client'         => 'client',
        
        'kopor_login_url'           => wp_login_url(),
    ];
}

function kopor_initialize_default_options() {
    $defaults = kopor_get_default_field_mappings();

    foreach ($defaults as $key => $default_value) {
        if (get_option($key) === false) {
            add_option($key, $default_value);
        }
    }
}
add_action('admin_init', 'kopor_initialize_default_options');

function kopor_get_portal_roles() {
    return [
        'admin'  => get_option('kopor_role_admin', 'admin'),
        'staff'  => get_option('kopor_role_staff', 'staff'),
        'client' => get_option('kopor_role_client', 'client'),
    ];
}

function kopor_is_secondary_entry($entry_id) {
    global $wpdb;
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $has_submission_id = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d AND meta_key = %s AND meta_value != ''",
        $entry_id,
        $kopor_submission_id_meta_key
    ));
    
    return ($has_submission_id > 0);
}

function kopor_render_pagination_links($total_pages, $current_page, $current_params) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $output = '<div class="kopor-pagination">';
    $base_url = is_admin() ? admin_url('admin.php') : get_permalink();
    
    if ($current_page > 1) {
        $params = $current_params;
        $params['kopor_paged'] = $current_page - 1;
        unset($params['submit'], $params['_wpnonce'], $params['kopor_filter_security'], $params['entry_id']);
        $link = add_query_arg(urlencode_deep($params), $base_url);
        $output .= '<a href="' . esc_url($link) . '">&laquo; ' . esc_html__('Prev', 'kosubmit-portal-lite') . '</a>';
    }

    for ($i = 1; $i <= $total_pages; $i++) {
        $params = $current_params;
        $params['kopor_paged'] = $i;
        unset($params['submit'], $params['_wpnonce'], $params['kopor_filter_security'], $params['entry_id']);

        $link = add_query_arg(urlencode_deep($params), $base_url);
        
        $class = ($i === $current_page) ? 'current' : '';
        
        $output .= '<a href="' . esc_url($link) . '" class="' . esc_attr($class) . '">' . intval($i) . '</a>';
    }
    
    if ($current_page < $total_pages) {
        $params = $current_params;
        $params['kopor_paged'] = $current_page + 1;
        unset($params['submit'], $params['_wpnonce'], $params['kopor_filter_security'], $params['entry_id']);
        $link = add_query_arg(urlencode_deep($params), $base_url);
        $output .= '<a href="' . esc_url($link) . '">' . esc_html__('Next', 'kosubmit-portal-lite') . ' &raquo;</a>';
    }
    
    $output .= '</div>';
    return $output;
}

function kopor_render_sidebar_profile() {
    $current_user = wp_get_current_user();
    $roles = kopor_get_portal_roles();
    $user_roles = (array) $current_user->roles;
    
    $is_client = in_array($roles['client'], $user_roles);
    
    $profile_btn_label = get_option('kopor_profile_btn_label', '');
    $profile_btn_url = get_option('kopor_profile_btn_url', '');
    $logout_btn_label = get_option('kopor_logout_btn_label', '');
    $logout_btn_url = get_option('kopor_logout_btn_url', '');
    $client_extra_btn_label = get_option('kopor_client_extra_btn_label', '');
    $client_extra_btn_url = get_option('kopor_client_extra_btn_url', '');
    
    // Ensure default labels exist
    if (empty($profile_btn_label)) {
        $profile_btn_label = __('Settings', 'kosubmit-portal-lite');
    }
    if (empty($logout_btn_label)) {
        $logout_btn_label = __('Logout', 'kosubmit-portal-lite');
    }
    
    if (empty($logout_btn_url)) {
        $logout_btn_url = wp_logout_url( get_permalink() );
    }
    
    $output = '<div class="kopor-sidebar-card kopor-sidebar-profile">';
    $output .= '<div class="user-name">' . esc_html($current_user->display_name) . '</div>';
    $output .= '<div class="user-email">' . esc_html($current_user->user_email) . '</div>';
    $output .= '<div class="profile-actions">';
    
    if (!empty($profile_btn_url)) {
        $output .= '<a href="' . esc_url($profile_btn_url) . '" class="kopor-btn kopor-btn-secondary">' . esc_html($profile_btn_label) . '</a>';
    } else {
        // The trigger button
        $output .= '<a href="#" class="kopor-btn kopor-btn-secondary kopor-modal-trigger" data-target="#kopor-profile-disabled-modal">' . esc_html($profile_btn_label) . '</a>';
        
        // The hidden modal content it pulls from
        $output .= '<div id="kopor-profile-disabled-modal" class="kopor-hidden-form-container">';
        $output .= '<h3 style="margin-top:0; font-size: 22px; color: var(--kopor-text-color);">' . esc_html__('Profile Unavailable', 'kosubmit-portal-lite') . '</h3>';
        $output .= '<p style="color: rgba(var(--kopor-text-color-rgb), 0.7); font-size: 15px; line-height: 1.6; margin: 15px 0 25px 0;">' . esc_html__('Front-end profile management is not currently enabled for this portal. Please contact the site administrator if you need to update your account details or password.', 'kosubmit-portal-lite') . '</p>';
        $output .= '<button class="kopor-btn kopor-btn-primary kopor-modal-close" style="width: 100%; margin: 0; padding: 12px;">' . esc_html__('Return to Dashboard', 'kosubmit-portal-lite') . '</button>';
        $output .= '</div>';
        

    }
    
    $output .= '<a href="' . esc_url($logout_btn_url) . '" class="kopor-btn kopor-btn-secondary">' . esc_html($logout_btn_label) . '</a>';
    
    $output .= '</div>'; 
    $output .= '</div>'; 
    
    return $output;
    
    ob_start();
    ?>
    <div class="kopor-sidebar-card kopor-sidebar-profile">
        <div class="user-name"><?php echo esc_html($current_user->display_name); ?></div>
        <div class="user-email"><?php echo esc_html($current_user->user_email); ?></div>
        <div class="profile-actions">
            <a href="<?php echo esc_url($profile_btn_url); ?>" class="kopor-btn kopor-btn-secondary">
                <?php echo esc_html($profile_btn_label); ?>
            </a>
            <a href="<?php echo esc_url($logout_btn_url); ?>" class="kopor-btn kopor-btn-secondary">
                <?php echo esc_html($logout_btn_label); ?>
            </a>
            
            <?php if ($is_client && !empty($client_extra_btn_label) && !empty($client_extra_btn_url)): ?>
            <a href="<?php echo esc_url($client_extra_btn_url); ?>" class="kopor-btn kopor-btn-primary" style="width: 100%; margin-top: 8px;">
                <?php echo esc_html($client_extra_btn_label); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function kopor_render_sidebar_stats() {
    global $wpdb;
    
    $current_user = wp_get_current_user();
    $roles = kopor_get_portal_roles();
    $user_roles = (array) $current_user->roles;
    
    $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
    $is_staff = in_array($roles['staff'], $user_roles);
    
    if (!$is_admin && !$is_staff) {
        return '';
    }
    
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    $kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');
    
    $monitored_forms = kopor_get_monitored_form_ids();
    $monitored_forms = array_map('intval', array_filter($monitored_forms));
    
    if (empty($monitored_forms)) {
        return '';
    }
    
    $form_placeholders = implode(',', array_fill(0, count($monitored_forms), '%d'));
    
    $where_staff = '';
    $params_staff = [];

    if ($is_staff && !$is_admin) {
        $where_staff = " AND e.entry_id IN (
            SELECT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
            WHERE meta_key = %s AND meta_value = %s
        )";
        $params_staff[] = $kopor_assigned_meta_key;
        $params_staff[] = $current_user->user_login;
    }
    
    $total_query = "SELECT COUNT(DISTINCT e.entry_id) 
         FROM {$wpdb->prefix}frmt_form_entry e
         LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary
            ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != ''
         WHERE e.form_id IN ($form_placeholders) AND m_secondary.entry_id IS NULL" . $where_staff;

    $params_total = array_merge([$kopor_submission_id_meta_key], $monitored_forms, $params_staff);
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    $total = $wpdb->get_var($wpdb->prepare($total_query, $params_total));
    
    $pending_statuses = ['new', 'in_process', 'awaiting_client_docs', 'docs_under_review', 'awaiting_client_review', 'final_review'];
    $pending_placeholders = implode(',', array_fill(0, count($pending_statuses), '%s'));
    
    $pending_query = "SELECT COUNT(DISTINCT e.entry_id)
         FROM {$wpdb->prefix}frmt_form_entry e
         LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_status
            ON e.entry_id = m_status.entry_id AND m_status.meta_key = %s
         LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary
            ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != ''
         WHERE e.form_id IN ($form_placeholders) AND m_secondary.entry_id IS NULL
         AND (m_status.meta_value IN ($pending_placeholders) OR m_status.meta_value IS NULL)" . $where_staff;

    $params_pending = array_merge(
        [$kopor_status_meta_key, $kopor_submission_id_meta_key],
        $monitored_forms,
        $pending_statuses,
        $params_staff
    );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    $pending = $wpdb->get_var($wpdb->prepare($pending_query, $params_pending));
    
    $complete_query = "SELECT COUNT(DISTINCT e.entry_id)
         FROM {$wpdb->prefix}frmt_form_entry e
         INNER JOIN {$wpdb->prefix}frmt_form_entry_meta m_status
            ON e.entry_id = m_status.entry_id AND m_status.meta_key = %s AND m_status.meta_value = 'complete'
         LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary
            ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != ''
         WHERE e.form_id IN ($form_placeholders) AND m_secondary.entry_id IS NULL" . $where_staff;

    $params_complete = array_merge(
        [$kopor_status_meta_key, $kopor_submission_id_meta_key],
        $monitored_forms,
        $params_staff
    );

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    $complete = $wpdb->get_var($wpdb->prepare($complete_query, $params_complete));
    
    ob_start();
    ?>
    <div class="kopor-sidebar-card">
        <h3><?php esc_html_e('Statistics', 'kosubmit-portal-lite'); ?></h3>
        <div class="kopor-sidebar-stats">
            <div class="kopor-stat-row">
                <span class="kopor-stat-label">
                    <?php echo ($is_staff && !$is_admin) ? esc_html__('Total Assigned', 'kosubmit-portal-lite') : esc_html__('Total Submissions', 'kosubmit-portal-lite'); ?>
                </span>
                <span class="kopor-stat-value"><?php echo esc_html($total); ?></span>
            </div>
            <div class="kopor-stat-row">
                <span class="kopor-stat-label"><?php esc_html_e('Pending', 'kosubmit-portal-lite'); ?></span>
                <span class="kopor-stat-value"><?php echo esc_html($pending); ?></span>
            </div>
            <div class="kopor-stat-row">
                <span class="kopor-stat-label"><?php esc_html_e('Complete', 'kosubmit-portal-lite'); ?></span>
                <span class="kopor-stat-value"><?php echo esc_html($complete); ?></span>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function kopor_is_main_form($form_id) {
    $monitored_forms = kopor_get_monitored_form_ids();
    
    if (!empty($monitored_forms)) {
        return in_array((int)$form_id, $monitored_forms, true);
    }
    
    // Fallback safety check
    $secondary_forms = [
        get_option('kopor_upload_client_review_form_id'),
        get_option('kopor_upload_final_form_id'),
        get_option('kopor_upload_client_docs_form_id')
    ];
    
    return !in_array($form_id, array_filter($secondary_forms));
}

function kopor_get_main_form_id() {
    $main_form_id = get_option('kopor_main_form_id');
    return !empty($main_form_id) ? (int)$main_form_id : null;
}

// ============================================
// MULTI-FORM API HELPERS (Bridge for Pro)
// ============================================

/**
 * 1. Get all main forms being tracked by the portal
 */
function kopor_get_monitored_form_ids() {
    $main_form_id = get_option('kopor_main_form_id');
    $forms = !empty($main_form_id) ? [ (int) $main_form_id ] : [];
    
    // PRO HOOK: Allows the Pro add-on to return an array of multiple form IDs
    return apply_filters('kopor_monitored_form_ids', $forms);
}

/**
 * 2. Get a specific meta key for a specific form
 */
function kopor_get_form_meta_key($form_id, $key_type) {
    // Fallback to global defaults for Lite
    $meta_key = get_option($key_type);
    
    // PRO HOOK: Allows Pro to check its workflow array and return the form-specific key
    return apply_filters('kopor_form_meta_key', $meta_key, $form_id, $key_type);
}

/**
 * 3. Get the associated secondary form (review, final, docs) for a given main form
 */
function kopor_get_secondary_form_id($main_form_id, $type) {
    // Map the type to the global setting in Lite
    $option_map = [
        'review'      => 'kopor_upload_client_review_form_id',
        'final'       => 'kopor_upload_final_form_id',
        'client_docs' => 'kopor_upload_client_docs_form_id',
    ];
    
    $form_id = isset($option_map[$type]) ? get_option($option_map[$type]) : '';
    
    // PRO HOOK: Allows Pro to return the specific secondary form tied to this workflow
    return apply_filters('kopor_secondary_form_id', $form_id, $main_form_id, $type);
}

/**
 * kosubmit portal lite - Auto-Detect Page IDs
 * Automatically finds the pages containing the portal shortcode and the main Forminator form.
 */
add_action('admin_init', 'kopor_auto_detect_page_settings');

function kopor_auto_detect_page_settings() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $page_slug = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

    if (strpos($page_slug, 'kopor') === false) {
        return; 
    }

    global $wpdb;

    // 1. Auto-Detect Portal Page ID
    $portal_page_id = get_option('kopor_portal_page_id', 0);
    
    if (!$portal_page_id) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $detected_portal_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'page' 
             AND post_status = 'publish' 
             AND post_content LIKE %s 
             LIMIT 1",
            '%[kopor_portal]%'
        ));
        
        if ($detected_portal_id) {
            update_option('kopor_portal_page_id', intval($detected_portal_id));
        }
    }

    // 2. Auto-Detect Main Form Page ID
    $main_form_page_id = get_option('kopor_main_form_page_id', 0);
    $main_form_id = get_option('kopor_main_form_id', 0);
    
    if (!$main_form_page_id && $main_form_id) {
        
        $form_id = intval($main_form_id);
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $detected_form_page_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
             WHERE post_type = 'page' 
             AND post_status = 'publish' 
             AND (post_content LIKE %s OR post_content LIKE %s)
             LIMIT 1",
            '%[forminator_form id="' . $form_id . '"%',
            '%wp:forminator/form {"formId":"' . $form_id . '"%'
        ));
        
        if ($detected_form_page_id) {
            update_option('kopor_main_form_page_id', intval($detected_form_page_id));
        }
    }
}