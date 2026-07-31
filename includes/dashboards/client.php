<?php
// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

/**
 * V12.2.3: Renders the Client Dashboard with LIST VIEW showing their submissions (Lite Version).
 * - FIXED: Removed arbitrary trialware limits. Full pagination restored.
 * - Updated with Compact Status Badges & 6-Column Grid Layout.
 */
function kopor_client_dashboard_view() {
    global $wpdb;
    
    nocache_headers();
    
    $current_user = wp_get_current_user();
    $roles = kopor_get_portal_roles();
    
    if (!current_user_can($roles['client'])) {
        return '<div class="kopor-empty-state">' . esc_html__('Permission denied. You must be a portal client to view this dashboard.', 'kosubmit-portal-lite') . '</div>';
    }

    ob_start();
    
    $kopor_client_meta_key = get_option('kopor_client_name_meta');
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta');
    $kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');
    $kopor_user_id_meta_key = get_option('kopor_user_id_meta'); 
    
    $current_user_email = $current_user->user_email;
    
    // COMPLIANCE FIX: Implemented proper pagination logic instead of hard limit
    $per_page = 15; 
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $current_page = isset($_GET['kopor_paged']) ? max(1, intval(wp_unslash($_GET['kopor_paged']))) : 1;
    $offset = ($current_page - 1) * $per_page;
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    
    $main_form_id = get_option('kopor_main_form_id');

    $kopor_user_email_meta_key = get_option('kopor_user_email_meta', 'email-1');

    // Update the base JOIN so we can check both the hidden field (m_user) and the email field (m_email)
    $sql_base_join = "
        FROM {$wpdb->prefix}frmt_form_entry e
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m1 
            ON e.entry_id = m1.entry_id AND m1.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m2 
            ON e.entry_id = m2.entry_id AND m2.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m3 
            ON e.entry_id = m3.entry_id AND m3.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_user 
            ON e.entry_id = m_user.entry_id AND m_user.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_email 
            ON e.entry_id = m_email.entry_id AND m_email.meta_key = %s
        WHERE e.form_id = %d
        AND e.entry_id NOT IN (
            SELECT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
            WHERE meta_key = %s AND meta_value != '' AND meta_value IS NOT NULL
        )
    ";

    // Now look for matches in either the hidden field OR the fallback email field
    $where_clauses = [" AND (m_user.meta_value = %s OR m_user.meta_value = %s OR m_email.meta_value = %s)"];
    
    $base_params = [$kopor_client_meta_key, $kopor_assigned_meta_key, $kopor_status_meta_key, $kopor_user_id_meta_key, $kopor_user_email_meta_key, intval($main_form_id), $kopor_submission_id_meta_key];
    $filter_params = [$current_user_email, $current_user->ID, $current_user_email]; 

    $all_params = array_merge($base_params, $filter_params);
    $where_sql = implode('', $where_clauses);
    
    $sql_count = "SELECT COUNT(DISTINCT e.entry_id) " . $sql_base_join . $where_sql;
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $total_entries = $wpdb->get_var($wpdb->prepare($sql_count, $all_params));
    
    // COMPLIANCE FIX: Apply offset and limit
    $limit_clause = " LIMIT " . intval($per_page) . " OFFSET " . intval($offset);
    $main_params = $all_params;
    
    $sql_select = "
        SELECT 
            e.entry_id, 
            e.form_id, 
            e.date_created, 
            m1.meta_value AS client_name,
            m2.meta_value AS assigned_staff,
            m3.meta_value AS submission_status
        " . $sql_base_join . $where_sql . "
        GROUP BY e.entry_id
        ORDER BY e.date_created DESC
        " . $limit_clause;
    
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $entries = $wpdb->get_results($wpdb->prepare($sql_select, $main_params));
    
    if (current_user_can('manage_options') && defined('WP_DEBUG') && WP_DEBUG) {
        echo '<div style="background: #fff3cd; padding: 10px; margin: 10px 0; border-radius: 4px;">';
        echo '<strong>DEBUG (Admin only):</strong><br>';
        echo 'Looking for entries with email: <code>' . esc_html($current_user_email) . '</code><br>';
        echo 'Or user ID: <code>' . esc_html($current_user->ID) . '</code><br>';
        echo 'Using meta key: <code>' . esc_html($kopor_user_id_meta_key) . '</code><br>';
        echo 'Found entries: <strong>' . esc_html($total_entries) . '</strong>';
        echo '</div>';
    }
    
    echo '<div class="kopor-list-with-sidebar">';
    echo '<div class="kopor-list-main">';
    
    echo '<h2>' . esc_html__('Client Portal Dashboard', 'kosubmit-portal-lite') . '</h2>';
      
    /* translators: %s: Display name of the user */
    echo '<p>' . sprintf(esc_html__('Welcome back, %s.', 'kosubmit-portal-lite'), esc_html($current_user->display_name)) . '</p>';

    echo '<div class="kopor-client-dashboard">';
    
    if (empty($entries)) {
        echo '<div class="kopor-empty-state" style="padding: 40px 20px;">';
        echo '<h3 style="margin-top:0;">' . esc_html__('No Submissions Yet', 'kosubmit-portal-lite') . '</h3>';
        echo '<p style="margin-bottom: 20px;">' . esc_html__('You haven\'t submitted any forms yet. Get started by creating your first submission.', 'kosubmit-portal-lite') . '</p>';
        
        $client_extra_btn_label = get_option('kopor_client_extra_btn_label', '');
        $client_extra_btn_url = get_option('kopor_client_extra_btn_url', '');
        
        if (!empty($client_extra_btn_label) && !empty($client_extra_btn_url)) {
            echo '<a href="' . esc_url($client_extra_btn_url) . '" class="kopor-btn kopor-btn-primary">';
            echo esc_html($client_extra_btn_label);
            echo '</a>';
        }
        echo '</div>';
        
    } else {
        $forms_cache = []; 
        $all_statuses = kopor_get_submission_statuses();

        echo '<div class="kopor-submissions-wrapper">';
        
        echo '<div class="kopor-submissions-list">';
        
        // 6-Column Header
        echo '<div class="kopor-list-header">';
        echo '<div class="kopor-list-cell">' . esc_html__('Entry ID', 'kosubmit-portal-lite') . '</div>';
        echo '<div class="kopor-list-cell">' . esc_html__('Form', 'kosubmit-portal-lite') . '</div>';
        echo '<div class="kopor-list-cell">' . esc_html__('Assigned Staff', 'kosubmit-portal-lite') . '</div>';
        echo '<div class="kopor-list-cell">' . esc_html__('Date', 'kosubmit-portal-lite') . '</div>';
        echo '<div class="kopor-list-cell">' . esc_html__('Status', 'kosubmit-portal-lite') . '</div>';
        echo '<div class="kopor-list-cell">' . esc_html__('Action', 'kosubmit-portal-lite') . '</div>';
        echo '</div>';

        foreach ($entries as $entry) {
            
            if (!isset($forms_cache[$entry->form_id])) {
                if (class_exists('Forminator_API')) {
                    $form_obj = Forminator_API::get_form($entry->form_id);
                    $forms_cache[$entry->form_id] = $form_obj;
                } else {
                    $forms_cache[$entry->form_id] = null;
                }
            } else {
                $form_obj = $forms_cache[$entry->form_id];
            }
            
            $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : 'Form #' . $entry->form_id;
            $assigned_staff = $entry->assigned_staff ?: esc_html__('Unassigned', 'kosubmit-portal-lite');
            
            $current_status = $entry->submission_status ?: 'new_application';
            $status_label = $all_statuses[$current_status] ?? esc_html__('Unknown Status', 'kosubmit-portal-lite');
            $status_class = esc_attr($current_status);

            // EXTRACT THE PERCENTAGE FOR THE COMPACT BADGE
            preg_match('/\(([\d]+%)\)/', $status_label, $matches);
            $compact_status = !empty($matches[1]) ? $matches[1] : $status_label;

            $detail_url = add_query_arg([
                'entry_id' => $entry->entry_id, 
                'kopor_entry_nonce' => wp_create_nonce('kopor_view_entry_' . $entry->entry_id)
            ], get_permalink());
            
            echo '<div class="kopor-list-row">';
            
            // 1. ID
            echo '<div class="kopor-list-cell kopor-list-cell-id" data-label="' . esc_attr__('Entry ID:', 'kosubmit-portal-lite') . '">';
            echo '#' . esc_html($entry->entry_id);
            echo '</div>';
            
            // 2. Form Name
            echo '<div class="kopor-list-cell kopor-list-cell-form" data-label="' . esc_attr__('Form:', 'kosubmit-portal-lite') . '">';
            echo '<strong>' . esc_html($form_name) . '</strong>';
            echo '</div>';

            // 3. Staff (Separated out)
            echo '<div class="kopor-list-cell kopor-list-cell-staff" data-label="' . esc_attr__('Staff:', 'kosubmit-portal-lite') . '" style="font-size: 0.9em; opacity: 0.8;">';
            echo esc_html($assigned_staff);
            echo '</div>';
            
            // 4. Date
            echo '<div class="kopor-list-cell kopor-list-cell-date" data-label="' . esc_attr__('Date:', 'kosubmit-portal-lite') . '">';
            echo esc_html(date_i18n(get_option('date_format'), strtotime($entry->date_created)));
            echo '</div>';
            
            // 5. Status (Compact Pill)
            echo '<div class="kopor-list-cell kopor-list-cell-status" data-label="' . esc_attr__('Status:', 'kosubmit-portal-lite') . '">';
            echo '<span class="kopor-status-badge kopor-badge-compact kopor-status-' . esc_attr($status_class) . '" title="' . esc_attr($status_label) . '">' . esc_html($compact_status) . '</span>';
            echo '</div>';
            
            // 6. Action
            echo '<div class="kopor-list-cell kopor-list-cell-action" data-label="">';
            echo '<a href="' . esc_url($detail_url) . '" class="kopor-btn kopor-btn-primary">' . esc_html__('View Details', 'kosubmit-portal-lite') . '</a>';
            echo '</div>';
            
            echo '</div>'; 
        } 

        echo '</div>'; 

        echo '</div>'; 

        // Render pagination links
        $total_pages = ceil($total_entries / $per_page);
        if (function_exists('kopor_render_pagination_links')) {
            echo wp_kses_post(kopor_render_pagination_links($total_pages, $current_page, []));
        }
        
    } 

    echo '</div>'; 
    echo '</div>'; 
    
    echo '<div class="kopor-list-sidebar">';
    echo wp_kses_post(kopor_render_sidebar_profile());
    echo '</div>'; 
    
    echo '</div>'; 
    
    return ob_get_clean();
}