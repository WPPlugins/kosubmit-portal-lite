<?php
// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

/**
 * V12.1.7: Renders the Staff Dashboard with LIST VIEW showing only assigned submissions (Lite Version).
 * - FIXED: Removed arbitrary trialware limits. Full pagination restored.
 * - Updated with Compact Status Badges & 6-Column Grid Layout.
 */
function kopor_staff_dashboard_view() {
    global $wpdb;
    
    nocache_headers();
    
    $output = '';

    $kopor_client_meta_key = get_option('kopor_client_name_meta', 'name-1');
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
    $kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');

    $current_user = wp_get_current_user();
    $staff_login = $current_user->user_login;
    $all_statuses = kopor_get_submission_statuses();
    
    $roles = kopor_get_portal_roles();
    $user_roles = (array) $current_user->roles;
    
    $is_staff = in_array($roles['staff'], $user_roles);
    $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
    
    if (!$is_staff && !$is_admin) {
        return '<div class="kopor-empty-state">' . esc_html__('Permission denied. You must be a staff member to view this dashboard.', 'kosubmit-portal-lite') . '</div>';
    }

    $filter_form_id = isset($_GET['kopor_filter_form']) ? sanitize_text_field(wp_unslash($_GET['kopor_filter_form'])) : '';
    $filter_status = isset($_GET['kopor_filter_status']) ? sanitize_text_field(wp_unslash($_GET['kopor_filter_status'])) : '';
    $filter_date_start = isset($_GET['kopor_date_start']) ? sanitize_text_field(wp_unslash($_GET['kopor_date_start'])) : '';
    $filter_date_end = isset($_GET['kopor_date_end']) ? sanitize_text_field(wp_unslash($_GET['kopor_date_end'])) : '';
    
    // COMPLIANCE FIX: Setup pagination parameters
    $per_page = 25; 
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current_page = isset($_GET['kopor_paged']) ? max(1, intval(wp_unslash($_GET['kopor_paged']))) : 1;
    $offset = ($current_page - 1) * $per_page;
    
    $is_filtering = !empty($filter_form_id) || !empty($filter_status) || !empty($filter_date_start) || !empty($filter_date_end);
    
    if ($is_filtering) {
        if (!isset($_GET['kopor_staff_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['kopor_staff_nonce'])), 'kopor_staff_filter_action')) {
            $filter_form_id = '';
            $filter_status = '';
            $filter_date_start = '';
            $filter_date_end = '';
            $is_filtering = false;
            $output .= '<div class="kopor-toast-trigger" data-type="error" data-message="' . esc_attr__('Security check failed. Filters have been reset.', 'kosubmit-portal-lite') . '"></div>';
        }
    }

    $output .= '<div class="kopor-list-with-sidebar">';
    $output .= '<div class="kopor-list-main">';

    $output .= '<h2>' . esc_html__('Your Assigned Submissions', 'kosubmit-portal-lite') . '</h2>';
    
    // COMPLIANCE FIX: Removed limit warning, added Lite notice.
    $output .= '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' .
         esc_html__('You are using kosubmit portal lite.', 'kosubmit-portal-lite') . 
         '</p></div>';
    
    $output .= '<form method="get" class="kopor-filter-form">';
    
    $output .= wp_nonce_field('kopor_staff_filter_action', 'kopor_staff_nonce', true, false);
    
    if (is_admin() && isset($_GET['page'])) {
        $output .= '<input type="hidden" name="page" value="' . esc_attr(sanitize_text_field(wp_unslash($_GET['page']))) . '" />';
    } elseif (!is_admin()) {
        $output .= '<input type="hidden" name="page_id" value="' . get_queried_object_id() . '" />';
    }
    
    $output .= '<input type="hidden" name="kopor_paged" value="1" />';

    $output .= '<label for="kopor_filter_status">' . esc_html__('Status:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<select name="kopor_filter_status" id="kopor_filter_status" class="kopor-input">';
    $output .= '<option value="">' . esc_html__('All Statuses', 'kosubmit-portal-lite') . '</option>';
    foreach ($all_statuses as $slug => $label) {
        $selected = selected($filter_status, $slug, false);
        $output .= '<option value="' . esc_attr($slug) . '" ' . $selected . '>' . esc_html($label) . '</option>';
    }
    $output .= '</select>';

    $main_form_id = get_option('kopor_main_form_id');

    $output .= '<label for="kopor_filter_form">' . esc_html__('Form:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<select name="kopor_filter_form" id="kopor_filter_form" class="kopor-input">';
    $output .= '<option value="">' . esc_html__('Main Form', 'kosubmit-portal-lite') . '</option>';

    if ($main_form_id) {
        $form_name = 'Form #' . $main_form_id;
        if (class_exists('Forminator_API')) {
            $form_obj = Forminator_API::get_form($main_form_id);
            $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : $form_name;
        }
        $output .= '<option value="' . esc_attr($main_form_id) . '" selected disabled>' . esc_html($form_name) . '</option>';
    }

    $output .= '</select>';
    
    $output .= '<label for="kopor_date_start">' . esc_html__('From:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<input type="date" name="kopor_date_start" id="kopor_date_start" class="kopor-input" value="' . esc_attr($filter_date_start) . '" />';
    $output .= '<label for="kopor_date_end">' . esc_html__('To:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<input type="date" name="kopor_date_end" id="kopor_date_end" class="kopor-input" value="' . esc_attr($filter_date_end) . '" />';

    $output .= '<button type="submit" class="kopor-btn kopor-btn-primary">' . esc_html__('Filter', 'kosubmit-portal-lite') . '</button>';
    
    if ($is_filtering) {
        $reset_url = remove_query_arg(['kopor_filter_status', 'kopor_filter_form', 'kopor_date_start', 'kopor_date_end', 'kopor_paged', 'kopor_staff_nonce']);
        $output .= '<a href="' . esc_url($reset_url) . '" class="kopor-btn kopor-btn-secondary">' . esc_html__('Reset', 'kosubmit-portal-lite') . '</a>';
    }
    
    $output .= '</form>';

    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');

    $sql_base_join = "
        FROM {$wpdb->prefix}frmt_form_entry e
        INNER JOIN {$wpdb->prefix}frmt_form_entry_meta m_staff
            ON e.entry_id = m_staff.entry_id 
            AND m_staff.meta_key = %s 
            AND m_staff.meta_value = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_client
            ON e.entry_id = m_client.entry_id AND m_client.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_status
            ON e.entry_id = m_status.entry_id AND m_status.meta_key = %s
        WHERE e.form_id = %d
        AND e.entry_id NOT IN (
            SELECT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
            WHERE meta_key = %s AND meta_value != '' AND meta_value IS NOT NULL
        )
    ";

    $base_params = [$kopor_assigned_meta_key, $staff_login, $kopor_client_meta_key, $kopor_status_meta_key, intval($main_form_id), $kopor_submission_id_meta_key];
    $filter_params = [];
    $where_clauses = [];

    if (!empty($filter_status)) {
        $where_clauses[] = " AND m_status.meta_value = %s ";
        $filter_params[] = $filter_status;
    }

    if (!empty($filter_form_id)) {
        $where_clauses[] = " AND e.form_id = %d ";
        $filter_params[] = intval($filter_form_id);
    }

    if (!empty($filter_date_start)) {
        $where_clauses[] = " AND e.date_created >= %s ";
        $filter_params[] = $filter_date_start . ' 00:00:00';
    }
    if (!empty($filter_date_end)) {
        $where_clauses[] = " AND e.date_created <= %s ";
        $filter_params[] = $filter_date_end . ' 23:59:59';
    }

    $all_params = array_merge($base_params, $filter_params);
    $where_sql = implode('', $where_clauses);
    
    $sql_count = "SELECT COUNT(DISTINCT e.entry_id) " . $sql_base_join . $where_sql;
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $total_entries = $wpdb->get_var($wpdb->prepare($sql_count, $all_params));
    
    // COMPLIANCE FIX: Applying valid offset and limit for pagination
    $limit_clause = " LIMIT " . intval($per_page) . " OFFSET " . intval($offset);
    $main_params = $all_params;

    $sql_select = "
        SELECT 
            e.entry_id, 
            e.form_id, 
            e.date_created, 
            m_client.meta_value AS client_name,
            m_status.meta_value AS submission_status
        " . $sql_base_join . $where_sql . "
        GROUP BY e.entry_id
        ORDER BY e.date_created DESC
        " . $limit_clause;
    
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $entries = $wpdb->get_results($wpdb->prepare($sql_select, $main_params));

    $output .= '<div class="kopor-submissions-wrapper">';
    
    if (empty($entries)) {
        $output .= '<div class="kopor-empty-state">' . esc_html__('No submissions assigned to you yet. Contact your administrator to have submissions assigned to you.', 'kosubmit-portal-lite') . '</div>';
    } else {

        $output .= '<div class="kopor-submissions-list">';
        
        // 6-Column Header
        $output .= '<div class="kopor-list-header">';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Entry ID', 'kosubmit-portal-lite') . '</div>';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Client', 'kosubmit-portal-lite') . '</div>';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Form', 'kosubmit-portal-lite') . '</div>';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Date', 'kosubmit-portal-lite') . '</div>';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Status', 'kosubmit-portal-lite') . '</div>';
        $output .= '<div class="kopor-list-cell">' . esc_html__('Action', 'kosubmit-portal-lite') . '</div>';
        $output .= '</div>';

        $forms_cache = [];

        foreach ($entries as $entry) {
            
            if (!class_exists('Forminator_API')) {
                $output .= '<p class="kopor-error">' . esc_html__('Error: Forminator plugin not found.', 'kosubmit-portal-lite') . '</p>';
                break;
            }

            if (!isset($forms_cache[$entry->form_id])) {
                $form_obj = Forminator_API::get_form($entry->form_id);
                $forms_cache[$entry->form_id] = $form_obj;
            } else {
                $form_obj = $forms_cache[$entry->form_id];
            }
            $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : 'Form #' . $entry->form_id;
            
            $client_name = function_exists('kopor_format_field_value') ? kopor_format_field_value($entry->client_name ?: 'N/A') : esc_html($entry->client_name ?: 'N/A');
            $current_status_slug = $entry->submission_status ?: 'new_application';
            $current_status_label = $all_statuses[$current_status_slug] ?? esc_html__('Status Unknown', 'kosubmit-portal-lite');
            
            // EXTRACT THE PERCENTAGE FOR THE COMPACT BADGE
            preg_match('/\(([\d]+%)\)/', $current_status_label, $matches);
            $compact_status = !empty($matches[1]) ? $matches[1] : $current_status_label;

            $detail_url = add_query_arg([
                'entry_id' => $entry->entry_id, 
                'kopor_entry_nonce' => wp_create_nonce('kopor_view_entry_' . $entry->entry_id)
            ], get_permalink());
            
            $output .= '<div class="kopor-list-row">';
            
            // 1. ID
            $output .= '<div class="kopor-list-cell kopor-list-cell-id" data-label="' . esc_attr__('Entry ID:', 'kosubmit-portal-lite') . '">';
            $output .= '#' . esc_html($entry->entry_id);
            $output .= '</div>';
            
            // 2. Client
            $output .= '<div class="kopor-list-cell kopor-list-cell-client" data-label="' . esc_attr__('Client:', 'kosubmit-portal-lite') . '">';
            $output .= '<strong>' . esc_html($client_name) . '</strong>';
            $output .= '</div>';
            
            // 3. Form
            $output .= '<div class="kopor-list-cell kopor-list-cell-form" data-label="' . esc_attr__('Form:', 'kosubmit-portal-lite') . '" style="font-size: 0.9em; opacity: 0.8;">';
            $output .= esc_html($form_name);
            $output .= '</div>';
            
            // 4. Date
            $output .= '<div class="kopor-list-cell kopor-list-cell-date" data-label="' . esc_attr__('Date:', 'kosubmit-portal-lite') . '">';
            $output .= esc_html(date_i18n(get_option('date_format'), strtotime($entry->date_created)));
            $output .= '</div>';
            
            // 5. Status (Compact Pill)
            $output .= '<div class="kopor-list-cell kopor-list-cell-status" data-label="' . esc_attr__('Status:', 'kosubmit-portal-lite') . '">';
            $output .= '<span class="kopor-status-badge kopor-badge-compact kopor-status-' . esc_attr($current_status_slug) . '" title="' . esc_attr($current_status_label) . '">' . esc_html($compact_status) . '</span>';
            $output .= '</div>';
            
            // 6. Action
            $output .= '<div class="kopor-list-cell kopor-list-cell-action" data-label="">';
            $output .= '<a href="' . esc_url($detail_url) . '" class="kopor-btn kopor-btn-primary">' . esc_html__('View Details', 'kosubmit-portal-lite') . '</a>';
            $output .= '</div>';
            
            $output .= '</div>'; 
            
        } 

        $output .= '</div>'; 
        
        // COMPLIANCE FIX: Render pagination controls
        $total_pages = ceil($total_entries / $per_page);
        if (function_exists('kopor_render_pagination_links')) {
            $current_params = [];
            foreach (['kopor_filter_form', 'kopor_filter_status', 'kopor_date_start', 'kopor_date_end'] as $key) {
                if (isset($_GET[$key])) $current_params[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
            }
            $output .= wp_kses_post(kopor_render_pagination_links($total_pages, $current_page, $current_params));
        }

    }

    $output .= '</div>'; 
    $output .= '</div>'; 
    
    $output .= '<div class="kopor-list-sidebar">';
    $output .= wp_kses_post(kopor_render_sidebar_profile());
    $output .= wp_kses_post(kopor_render_sidebar_stats());
    $output .= '</div>'; 
    
    $output .= '</div>'; 

    return $output;
}