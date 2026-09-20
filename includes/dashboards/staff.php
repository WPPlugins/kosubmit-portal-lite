<?php
// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

/**
 *Renders the Staff Dashboard with LIST VIEW showing only assigned submissions (Lite Version).
 */
function kopor_staff_dashboard_view() {
    global $wpdb;
    
    nocache_headers();
    
    $output = '';

    $kopor_client_meta_key   = get_option('kopor_client_name_meta', 'name-1');
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
    $kopor_status_meta_key   = get_option('kopor_submission_status_meta', 'submission_status');

    $current_user = wp_get_current_user();
    $staff_login  = $current_user->user_login;
    
    $roles      = kopor_get_portal_roles();
    $user_roles = (array) $current_user->roles;
    
    $is_staff = in_array($roles['staff'], $user_roles);
    $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
    
    if (!$is_staff && !$is_admin) {
        return '<div class="kopor-empty-state">' . esc_html__('Permission denied. You must be a staff member to view this dashboard.', 'kosubmit-portal-lite') . '</div>';
    }

    $selected_form   = isset($_GET['form_filter']) ? intval(wp_unslash($_GET['form_filter'])) : 0;

    if ($selected_form > 0) {
        $all_statuses = kopor_get_submission_statuses($selected_form);
    } else {
        $all_statuses = kopor_get_all_active_statuses();
    }
    
    $selected_client = isset($_GET['client_filter']) ? sanitize_text_field(wp_unslash($_GET['client_filter'])) : '';
    $selected_status = isset($_GET['status_filter']) ? sanitize_text_field(wp_unslash($_GET['status_filter'])) : '';
    $start_date      = isset($_GET['start_date']) ? sanitize_text_field(wp_unslash($_GET['start_date'])) : '';
    $end_date        = isset($_GET['end_date']) ? sanitize_text_field(wp_unslash($_GET['end_date'])) : '';

    $per_page     = 25; 
    $current_page = isset($_GET['kopor_paged']) ? max(1, intval(wp_unslash($_GET['kopor_paged']))) : 1;
    $offset       = ($current_page - 1) * $per_page;

    $is_filtering = isset($_GET['kopor_filter_security']);
    if ($is_filtering && (!isset($_GET['kopor_filter_security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['kopor_filter_security'])), 'kopor_filter_nonce'))) {
        $selected_form = $selected_client = $selected_status = $start_date = $end_date = '';
        $is_filtering = false;
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $client_names = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE meta_key = %s", $kopor_client_meta_key));

    $output .= '<div class="kopor-list-with-sidebar">';
    $output .= '<div class="kopor-list-main">';

    $output .= '<h2>' . esc_html__('Your Assigned Submissions', 'kosubmit-portal-lite') . '</h2>';
    
    if (!apply_filters('kopor_is_pro_active', false)) {
        $output .= '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' .
             esc_html__('You are using kosubmit portal lite.', 'kosubmit-portal-lite') . 
             '</p></div>';
    }
    
    $output .= '<form method="get" class="kopor-filter-form">';
    $output .= wp_nonce_field('kopor_filter_nonce', 'kopor_filter_security', true, false);
    
    if (is_admin() && isset($_GET['page'])) {
        $output .= '<input type="hidden" name="page" value="' . esc_attr(sanitize_text_field(wp_unslash($_GET['page']))) . '" />';
    } elseif (!is_admin()) {
        $output .= '<input type="hidden" name="page_id" value="' . get_queried_object_id() . '" />';
    }
    
    $output .= '<input type="hidden" name="kopor_paged" value="1" />';

    // 1. Form Filter (Multi-Form Support)
    $output .= '<label>' . esc_html__('Form:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<select name="form_filter" class="kopor-input">';
    $output .= '<option value="0">' . esc_html__('All Forms', 'kosubmit-portal-lite') . '</option>';

    $monitored_forms = kopor_get_monitored_form_ids();
    $monitored_forms = array_map('intval', array_filter($monitored_forms));
    
    if (!empty($monitored_forms)) {
        foreach ($monitored_forms as $form_id) {
            if (!$form_id) continue;
            if (class_exists('Forminator_API')) {
                $form_obj  = Forminator_API::get_form($form_id);
                $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : 'Form #' . $form_id;
            } else {
                $form_name = 'Form #' . $form_id;
            }
            $selected = (intval($form_id) === $selected_form) ? 'selected' : '';
            $output  .= '<option value="' . esc_attr($form_id) . '" ' . $selected . '>' . esc_html($form_name) . '</option>';
        }
    }
    $output .= '</select>';

    // 2. Client Filter
    $output .= '<label>' . esc_html__('Client:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<select name="client_filter" class="kopor-input">';
    $output .= '<option value="">' . esc_html__('All Clients', 'kosubmit-portal-lite') . '</option>';
    if (!empty($client_names)) {
        foreach ($client_names as $name) {
            $selected   = ($name === $selected_client) ? 'selected' : '';
            $clean_name = function_exists('kopor_format_field_value') ? kopor_format_field_value($name) : esc_html($name);
            $output    .= '<option value="' . esc_attr($name) . '" ' . $selected . '>' . esc_html($clean_name) . '</option>';
        }
    }
    $output .= '</select>';

    // 3. Status Filter
    $output .= '<label>' . esc_html__('Status:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<select name="status_filter" class="kopor-input">';
    $output .= '<option value="">' . esc_html__('All Statuses', 'kosubmit-portal-lite') . '</option>';
    foreach ($all_statuses as $slug => $label) {
        $selected = selected($selected_status, $slug, false);
        $output  .= '<option value="' . esc_attr($slug) . '" ' . $selected . '>' . esc_html($label) . '</option>';
    }
    $output .= '</select>';

    // 4. Date Filters
    $output .= '<label>' . esc_html__('Start Date:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<input type="date" name="start_date" class="kopor-input" value="' . esc_attr($start_date) . '" />';

    $output .= '<label>' . esc_html__('End Date:', 'kosubmit-portal-lite') . '</label>';
    $output .= '<input type="date" name="end_date" class="kopor-input" value="' . esc_attr($end_date) . '" />';

    $output .= '<button type="submit" class="kopor-btn kopor-btn-primary">' . esc_html__('Filter', 'kosubmit-portal-lite') . '</button>';
    
    if ($is_filtering) {
        $reset_url = remove_query_arg(['form_filter', 'client_filter', 'status_filter', 'start_date', 'end_date', 'kopor_filter_security', 'kopor_paged']);
        $output   .= '<a href="' . esc_url($reset_url) . '" class="kopor-btn kopor-btn-secondary">' . esc_html__('Clear', 'kosubmit-portal-lite') . '</a>';
    }
    
    $output .= '</form>';

    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    
    if (empty($monitored_forms)) {
        $output .= '<div class="kopor-empty-state" style="color: #dc3545; border-color: #ffc8cf; background: #ffeef0;">' . esc_html__('No forms configured. Please set up a main form in plugin settings.', 'kosubmit-portal-lite') . '</div>';
    } else {
        $form_placeholders = implode(',', array_fill(0, count($monitored_forms), '%d'));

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
            WHERE e.form_id IN ($form_placeholders)
            AND e.entry_id NOT IN (
                SELECT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
                WHERE meta_key = %s AND meta_value != '' AND meta_value IS NOT NULL
            )
        ";

        $base_params   = array_merge(
            [$kopor_assigned_meta_key, $staff_login, $kopor_client_meta_key, $kopor_status_meta_key],
            $monitored_forms,
            [$kopor_submission_id_meta_key]
        );
        
        $filter_params = [];
        $where_clauses = [];

        if (!empty($selected_form)) {
            $where_clauses[] = " AND e.form_id = %d ";
            $filter_params[] = $selected_form;
        }
        if (!empty($selected_client)) {
            $where_clauses[] = " AND m_client.meta_value = %s ";
            $filter_params[] = $selected_client;
        }
        if (!empty($selected_status)) {
            $where_clauses[] = " AND m_status.meta_value = %s ";
            $filter_params[] = $selected_status;
        }
        if (!empty($start_date)) {
            $where_clauses[] = " AND e.date_created >= %s ";
            $filter_params[] = $start_date . ' 00:00:00';
        }
        if (!empty($end_date)) {
            $where_clauses[] = " AND e.date_created <= %s ";
            $filter_params[] = $end_date . ' 23:59:59';
        }

        $all_params = array_merge($base_params, $filter_params);
        $where_sql  = implode('', $where_clauses);
        
        $sql_count = "SELECT COUNT(DISTINCT e.entry_id) " . $sql_base_join . $where_sql;
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $total_entries = $wpdb->get_var($wpdb->prepare($sql_count, $all_params));
        
        $limit_clause = " LIMIT " . intval($per_page) . " OFFSET " . intval($offset);
        $main_params  = $all_params;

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
                
                $client_name         = function_exists('kopor_format_field_value') ? kopor_format_field_value($entry->client_name ?: 'N/A') : esc_html($entry->client_name ?: 'N/A');
                $current_status_slug  = $entry->submission_status ?: kopor_get_default_submission_status($entry->form_id);
                $current_status_label = $all_statuses[$current_status_slug] ?? esc_html__('Status Unknown', 'kosubmit-portal-lite');
                
                preg_match('/\(([\d]+%)\)/', $current_status_label, $matches);
                $compact_status = !empty($matches[1]) ? $matches[1] : $current_status_label;

                $detail_url = add_query_arg([
                    'entry_id'          => $entry->entry_id, 
                    'kopor_entry_nonce' => wp_create_nonce('kopor_view_entry_' . $entry->entry_id),
                    'cb'                => time()
                ], get_permalink());
                
                $output .= '<div class="kopor-list-row">';
                
                $output .= '<div class="kopor-list-cell kopor-list-cell-id" data-label="' . esc_attr__('Entry ID:', 'kosubmit-portal-lite') . '">#' . esc_html($entry->entry_id) . '</div>';
                $output .= '<div class="kopor-list-cell kopor-list-cell-client" data-label="' . esc_attr__('Client:', 'kosubmit-portal-lite') . '"><strong>' . esc_html($client_name) . '</strong></div>';
                $output .= '<div class="kopor-list-cell kopor-list-cell-form" data-label="' . esc_attr__('Form:', 'kosubmit-portal-lite') . '" style="font-size: 0.9em; opacity: 0.8;">' . esc_html($form_name) . '</div>';
                $output .= '<div class="kopor-list-cell kopor-list-cell-date" data-label="' . esc_attr__('Date:', 'kosubmit-portal-lite') . '">' . esc_html(date_i18n(get_option('date_format'), strtotime($entry->date_created))) . '</div>';
                $output .= '<div class="kopor-list-cell kopor-list-cell-status" data-label="' . esc_attr__('Status:', 'kosubmit-portal-lite') . '">';
                $output .= kopor_render_status_badge($entry->submission_status ?: kopor_get_default_submission_status($entry->form_id), $entry->form_id, true);
                $output .= '</div>';
                $output .= '<div class="kopor-list-cell kopor-list-cell-action" data-label=""><a href="' . esc_url($detail_url) . '" class="kopor-btn kopor-btn-primary">' . esc_html__('View Details', 'kosubmit-portal-lite') . '</a></div>';
                
                $output .= '</div>'; 
            } 

            $output .= '</div>'; 
            
            if (isset($total_entries, $per_page) && $total_entries > 0) {
            $total_pages = ceil($total_entries / $per_page);
            if (function_exists('kopor_render_pagination_links') && $total_pages > 1) {
                $current_params = [];
                foreach (['form_filter', 'client_filter', 'status_filter', 'start_date', 'end_date'] as $key) {
                    if (isset($_GET[$key])) $current_params[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
                }
                $output .= wp_kses_post(kopor_render_pagination_links($total_pages, $current_page, $current_params));
            }
        }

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