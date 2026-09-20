<?php
// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

/**
 * V13.0.2: Renders the Admin Dashboard with LIST VIEW showing submissions (Lite Version).
 * - Added standard pagination for submissions.
 * - Integrated CSV Export Upsell banner trigger.
 */
function kopor_admin_dashboard_view() {
    global $wpdb;
    
    $kopor_admin_inline_js = '';
    
    nocache_headers();
    
    $roles = kopor_get_portal_roles();

    if (!current_user_can('manage_options') && !in_array($roles['admin'], (array) wp_get_current_user()->roles)) {
        return '<div class="kopor-empty-state">' . esc_html__('Permission denied. You must be an administrator or portal admin to view this dashboard.', 'kosubmit-portal-lite') . '</div>';
    }

    $staff_creation_message = '';
    $show_settings_tab = false; 
    
    if (isset($_SERVER['REQUEST_METHOD']) && sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) === 'POST' && isset($_POST['new_staff_username'], $_POST['new_staff_email'])) {
        $show_settings_tab = true; 
        
        if (!isset($_POST['kopor_staff_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kopor_staff_nonce'])), 'kopor_staff_create')) {
            $staff_creation_message = '<div class="kopor-toast-trigger" data-type="error" data-message="' . esc_attr__('Security check failed.', 'kosubmit-portal-lite') . '"></div>';
        } else {
            if (!current_user_can('manage_options') && !in_array($roles['admin'], (array) wp_get_current_user()->roles)) {
                $staff_creation_message = '<div class="kopor-toast-trigger" data-type="error" data-message="' . esc_attr__('Permission denied to create users.', 'kosubmit-portal-lite') . '"></div>';
            } else {
                $username = sanitize_user(wp_unslash($_POST['new_staff_username']));
                $email = sanitize_email(wp_unslash($_POST['new_staff_email']));

                if (!username_exists($username) && !email_exists($email)) {
                    $password = wp_generate_password();
                    $user_id = wp_create_user($username, $password, $email);
                    
                    if (!is_wp_error($user_id)) {
                        wp_update_user(['ID' => $user_id, 'role' => $roles['staff']]);

                        if (function_exists('kopor_send_notification')) {
                            kopor_send_notification('staff_created', [
                                'user_id' => $user_id,
                                'username' => $username,
                                'password' => $password,
                                'user_email' => $email
                            ]);
                        }
                        
                        $staff_creation_message = '<div class="kopor-toast-trigger" data-type="success" data-message="' . esc_attr__('Staff user created and notified: ', 'kosubmit-portal-lite') . esc_attr($username) . '"></div>';
                    } else {
                        $staff_creation_message = '<div class="kopor-toast-trigger" data-type="error" data-message="' . esc_attr($user_id->get_error_message()) . '"></div>';
                    }
                } else {
                    $staff_creation_message = '<div class="kopor-toast-trigger" data-type="error" data-message="' . esc_attr__('User already exists.', 'kosubmit-portal-lite') . '"></div>';
                }
            }
        }
    }

    ob_start();
    
    $kopor_client_meta_key = get_option('kopor_client_name_meta');
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta');
    $kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');

    $selected_form = isset($_GET['form_filter']) ? intval(wp_unslash($_GET['form_filter'])) : 0;

    // Smart Status Loading: Form-specific vs. Global Master List
    if ($selected_form > 0) {
        $all_statuses = kopor_get_submission_statuses($selected_form);
    } else {
        $all_statuses = kopor_get_all_active_statuses();
    }
    
    $selected_client = isset($_GET['client_filter']) ? sanitize_text_field(wp_unslash($_GET['client_filter'])) : '';
    $selected_staff = isset($_GET['assigned_staff_filter']) ? sanitize_text_field(wp_unslash($_GET['assigned_staff_filter'])) : '';
    $start_date = isset($_GET['start_date']) ? sanitize_text_field(wp_unslash($_GET['start_date'])) : '';
    $end_date = isset($_GET['end_date']) ? sanitize_text_field(wp_unslash($_GET['end_date'])) : '';

    $is_filtering = isset($_GET['kopor_filter_security']);
    if ($is_filtering && (!isset($_GET['kopor_filter_security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['kopor_filter_security'])), 'kopor_filter_nonce'))) {
        $selected_form = $selected_client = $selected_staff = $start_date = $end_date = '';
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $client_names = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE meta_key = %s", $kopor_client_meta_key));

    $roles_slug = kopor_get_portal_roles();
    $staff_users_list = get_users([
        'role' => $roles_slug['staff'],
        'fields' => ['user_login']  
    ]);
    $assigned_staffs_logins = wp_list_pluck($staff_users_list, 'user_login');
    
    echo '<div class="kopor-list-with-sidebar">';
    echo '<div class="kopor-list-main">';

    echo '<h2>' . esc_html__('Portal Administration', 'kosubmit-portal-lite') . '</h2>';
    
    if (!apply_filters('kopor_is_pro_active', false)) {
        echo '<div class="notice notice-info inline" style="margin: 0 0 20px 0;"><p>' .
             esc_html__('You are using kosubmit portal lite.', 'kosubmit-portal-lite') . 
             '</p></div>';
    }

    echo '<div class="kopor-tab-nav">';
    echo '<button class="kopor-tab-button ' . ($show_settings_tab ? '' : 'active') . '" data-tab="submissions">' . esc_html__('Submissions', 'kosubmit-portal-lite') . '</button>';
    echo '<button class="kopor-tab-button ' . ($show_settings_tab ? 'active' : '') . '" data-tab="settings">' . esc_html__('Settings', 'kosubmit-portal-lite') . '</button>';
    echo '</div>';

    echo '<div id="submissions" class="kopor-tab-content ' . ($show_settings_tab ? '' : 'active') . '">';
    
    $selected_status = isset($_GET['status_filter']) ? sanitize_text_field(wp_unslash($_GET['status_filter'])) : '';

    echo '<form method="get" class="kopor-filter-form">';
    wp_nonce_field('kopor_filter_nonce', 'kopor_filter_security');
    
    if (!is_admin()) {
        $page_id = get_queried_object_id();
        echo '<input type="hidden" name="page_id" value="' . esc_attr($page_id) . '" />';
    }
    
    echo '<input type="hidden" name="kopor_paged" value="1" />'; 

    // 1. Form Filter (Multi-Form Support)
    echo '<label>' . esc_html__('Form:', 'kosubmit-portal-lite') . '</label>';
    echo '<select name="form_filter" class="kopor-input">';
    echo '<option value="0">' . esc_html__('All Forms', 'kosubmit-portal-lite') . '</option>';
    
    $monitored_forms = kopor_get_monitored_form_ids();
    $monitored_forms = array_map('intval', array_filter($monitored_forms));
    
    if (!empty($monitored_forms)) {
        foreach ($monitored_forms as $form_id) {
            if (!$form_id) continue;
            if (class_exists('Forminator_API')) {
                $form_obj = Forminator_API::get_form($form_id);
                $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : 'Form #' . $form_id;
            } else {
                $form_name = 'Form #' . $form_id;
            }
            $selected = (intval($form_id) === $selected_form) ? 'selected' : '';
            echo "<option value='". esc_attr($form_id) ."' " . esc_attr($selected) . ">" . esc_html($form_name) . "</option>";
        }
    }
    echo '</select>';

    // 2. Client Filter
    echo '<label>' . esc_html__('Client:', 'kosubmit-portal-lite') . '</label>';
    echo '<select name="client_filter" class="kopor-input">';
    echo '<option value="">' . esc_html__('All Clients', 'kosubmit-portal-lite') . '</option>';
    if (!empty($client_names)) {
        foreach ($client_names as $name) {
            $selected = ($name === $selected_client) ? 'selected' : '';
            $clean_name = function_exists('kopor_format_field_value') ? kopor_format_field_value($name) : esc_html($name);
            echo "<option value='" . esc_attr($name) . "' " . esc_attr($selected) . ">" . esc_html($clean_name) . "</option>";
        }
    }
    echo '</select>';

    // 3. Status Filter
    echo '<label>' . esc_html__('Status:', 'kosubmit-portal-lite') . '</label>';
    echo '<select name="status_filter" class="kopor-input">';
    echo '<option value="">' . esc_html__('All Statuses', 'kosubmit-portal-lite') . '</option>';
    foreach ($all_statuses as $slug => $label) {
        $selected = selected($selected_status, $slug, false);
        echo '<option value="' . esc_attr($slug) . '" ' . $selected . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';

    // 4. Assigned Staff Filter (Admin Only)
    echo '<label>' . esc_html__('Assigned Staff:', 'kosubmit-portal-lite') . '</label>';
    echo '<select name="assigned_staff_filter" class="kopor-input">';
        echo '<option value="">' . esc_html__('All Staff', 'kosubmit-portal-lite') . '</option>';
        if (!empty($assigned_staffs_logins)) {
            foreach ($assigned_staffs_logins as $staff_login) {
                $selected = ($staff_login === $selected_staff) ? 'selected' : '';
                echo '<option value="' . esc_attr($staff_login) . '" ' . esc_attr($selected) . '>' . esc_html($staff_login) . '</option>';
            }
        }
    echo '</select>';

    // 5. Dates
    echo '<label>' . esc_html__('Start Date:', 'kosubmit-portal-lite') . '</label>';
    echo '<input type="date" name="start_date" class="kopor-input" value="' . esc_attr($start_date) . '">';

    echo '<label>' . esc_html__('End Date:', 'kosubmit-portal-lite') . '</label>';
    echo '<input type="date" name="end_date" class="kopor-input" value="' . esc_attr($end_date) . '">';

    echo '<button type="submit" class="kopor-btn kopor-btn-primary">' . esc_html__('Filter', 'kosubmit-portal-lite') . '</button>';
    if ($is_filtering) {
        $reset_url = remove_query_arg(['form_filter', 'client_filter', 'status_filter', 'assigned_staff_filter', 'start_date', 'end_date', 'kopor_filter_security', 'kopor_paged']);
        echo '<a href="' . esc_url($reset_url) . '" class="kopor-btn kopor-btn-secondary">' . esc_html__('Clear', 'kosubmit-portal-lite') . '</a>';
    }
    echo '</form>';
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    
    if (empty($monitored_forms)) {
        echo '<div class="kopor-empty-state" style="color: #dc3545; border-color: #ffc8cf; background: #ffeef0;">' . esc_html__('No forms configured. Please set up a main form in plugin settings.', 'kosubmit-portal-lite') . '</div>';
    } else {
        
        $form_placeholders = implode(',', array_fill(0, count($monitored_forms), '%d'));
        
        $sql_base_join = "
        FROM {$wpdb->prefix}frmt_form_entry e
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m1 
            ON e.entry_id = m1.entry_id AND m1.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m2 
            ON e.entry_id = m2.entry_id AND m2.meta_key = %s
        LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m3 
            ON e.entry_id = m3.entry_id AND m3.meta_key = %s
        WHERE e.form_id IN ($form_placeholders)
        AND e.entry_id NOT IN (
            SELECT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
            WHERE meta_key = %s AND meta_value != '' AND meta_value IS NOT NULL
        )
        ";

        $base_params = array_merge(
            [$kopor_client_meta_key, $kopor_assigned_meta_key, $kopor_status_meta_key],
            $monitored_forms,
            [$kopor_submission_id_meta_key]
        );

        $filter_params = [];
        $where_clauses = [];

        if ($selected_form) {
            $where_clauses[] = " AND e.form_id = %d";
            $filter_params[] = $selected_form;
        }
        if ($selected_client) {
            $where_clauses[] = " AND m1.meta_value = %s";
            $filter_params[] = $selected_client;
        }
        if ($selected_staff) {
            $where_clauses[] = " AND m2.meta_value = %s";
            $filter_params[] = $selected_staff;
        }
        if ($start_date) {
            $where_clauses[] = " AND e.date_created >= %s";
            $filter_params[] = $start_date . ' 00:00:00'; 
        }
        if ($end_date) {
            $where_clauses[] = " AND e.date_created <= %s";
            $filter_params[] = $end_date . ' 23:59:59'; 
        }
        if ($selected_status) {
            $where_clauses[] = " AND m3.meta_value = %s";
            $filter_params[] = $selected_status;
        }

        $all_params = array_merge($base_params, $filter_params);
        $where_sql = implode('', $where_clauses);
        
        $sql_count = "SELECT COUNT(DISTINCT e.entry_id) " . $sql_base_join . $where_sql;
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $total_entries = $wpdb->get_var($wpdb->prepare($sql_count, $all_params));
        
        $per_page = 25;
        $current_page = isset($_GET['kopor_paged']) ? max(1, intval($_GET['kopor_paged'])) : 1;
        $offset = ($current_page - 1) * $per_page;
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

        if (empty($entries)) {
            echo '<div class="kopor-empty-state">' . esc_html__('No submissions found matching your criteria.', 'kosubmit-portal-lite') . '</div>';
        } else {
            $forms_cache = []; 
            
            echo '<div class="kopor-submissions-wrapper">';
            echo '<div class="kopor-submissions-list">';
            
            echo '<div class="kopor-list-header">';
            echo '<div class="kopor-list-cell">' . esc_html__('Entry ID', 'kosubmit-portal-lite') . '</div>';
            echo '<div class="kopor-list-cell">' . esc_html__('Client', 'kosubmit-portal-lite') . '</div>';
            echo '<div class="kopor-list-cell">' . esc_html__('Form', 'kosubmit-portal-lite') . '</div>';
            echo '<div class="kopor-list-cell">' . esc_html__('Date Submitted', 'kosubmit-portal-lite') . '</div>';
            echo '<div class="kopor-list-cell">' . esc_html__('Status', 'kosubmit-portal-lite') . '</div>';
            echo '<div class="kopor-list-cell">' . esc_html__('Action', 'kosubmit-portal-lite') . '</div>';
            echo '</div>';

            foreach ($entries as $entry) {
                if (class_exists('Forminator_API')) {
                    if (!isset($forms_cache[$entry->form_id])) {
                        $form_obj = Forminator_API::get_form($entry->form_id);
                        $forms_cache[$entry->form_id] = $form_obj;
                    } else {
                        $form_obj = $forms_cache[$entry->form_id];
                    }
                    $form_name = $form_obj && isset($form_obj->settings['formName']) ? $form_obj->settings['formName'] : 'Form #' . intval($entry->form_id);
                } else {
                    $form_name = 'Form #' . intval($entry->form_id);
                }
                
                $client_name = function_exists('kopor_format_field_value') ? kopor_format_field_value($entry->client_name ?: 'N/A') : esc_html($entry->client_name ?: 'N/A');
                $current_status = $entry->submission_status ?: kopor_get_default_submission_status($entry->form_id);
                $status_label = $all_statuses[$current_status] ?? esc_html__('Unknown Status', 'kosubmit-portal-lite');
                
                $detail_url = add_query_arg([
                    'entry_id' => $entry->entry_id, 
                    'kopor_entry_nonce' => wp_create_nonce('kopor_view_entry_' . $entry->entry_id),
                    'cb' => time()
                ], get_permalink());
                
                echo '<div class="kopor-list-row">';
                
                echo '<div class="kopor-list-cell kopor-list-cell-id" data-label="' . esc_attr__('Entry ID:', 'kosubmit-portal-lite') . '">';
                echo '#' . esc_html($entry->entry_id);
                echo '</div>';
                
                echo '<div class="kopor-list-cell kopor-list-cell-client" data-label="' . esc_attr__('Client:', 'kosubmit-portal-lite') . '">';
                echo '<strong>' . esc_html($client_name) . '</strong>'; 
                echo '</div>';
                
                echo '<div class="kopor-list-cell kopor-list-cell-form" data-label="' . esc_attr__('Form:', 'kosubmit-portal-lite') . '" style="font-size: 0.9em; opacity: 0.8;">';
                echo esc_html($form_name);
                echo '</div>';
                
                echo '<div class="kopor-list-cell kopor-list-cell-date" data-label="' . esc_attr__('Date:', 'kosubmit-portal-lite') . '">';
                echo esc_html(date_i18n(get_option('date_format'), strtotime($entry->date_created)));
                echo '</div>';
                
                echo '<div class="kopor-list-cell kopor-list-cell-status" data-label="' . esc_attr__('Status:', 'kosubmit-portal-lite') . '">';
                echo kopor_render_status_badge($entry->submission_status ?: kopor_get_default_submission_status($entry->form_id), $entry->form_id, false);
                echo '</div>';
                
                echo '<div class="kopor-list-cell kopor-list-cell-action" data-label="">';
                echo '<a href="' . esc_url($detail_url) . '" class="kopor-btn kopor-btn-primary">' . esc_html__('View Details', 'kosubmit-portal-lite') . '</a>';
                echo '</div>';
                
                echo '</div>'; 
            } 

            echo '</div>'; 
            
            // Render correct pagination links safely
            if (isset($total_entries, $per_page) && $total_entries > 0) {
                $total_pages = ceil($total_entries / $per_page);
                if (function_exists('kopor_render_pagination_links') && $total_pages > 1) {
                    $current_params = [];
                    foreach (['form_filter', 'client_filter', 'assigned_staff_filter', 'start_date', 'end_date'] as $key) {
                        if (isset($_GET[$key])) $current_params[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
                    }
                    echo wp_kses_post(kopor_render_pagination_links($total_pages, $current_page, $current_params));
                }
            }
            
            echo '</div>'; 
        } 
    }

    echo '</div>'; 

    echo '<div id="settings" class="kopor-tab-content ' . ($show_settings_tab ? 'active' : '') . '">';
    echo wp_kses_post($staff_creation_message); 

    $nonces = array(
        'staff_action' => wp_create_nonce('kopor_staff_action'),
        'export_clients' => wp_create_nonce('kopor_export_clients') 
    );

    // ============================================
    // SECTION 1: STAFF USERS
    // ============================================

    echo '<div class="kopor-settings-section kopor-staff-users-section">';
    echo '<h3>' . esc_html__('Staff Users', 'kosubmit-portal-lite') . '</h3>';
    echo '<p class="description">' . esc_html__('Manage staff user accounts with portal access.', 'kosubmit-portal-lite') . '</p>';

    echo '<div class="kopor-create-staff-form-wrapper" style="margin-bottom: 30px;">';
    echo '<h4 style="margin-bottom: 15px;">' . esc_html__('Create New Staff User', 'kosubmit-portal-lite') . '</h4>';
    echo '<form method="post" class="kopor-create-staff-form">';
    wp_nonce_field('kopor_staff_create', 'kopor_staff_nonce', false);
    echo '<div class="kopor-form-field">';
    echo '<label for="new_staff_username">' . esc_html__('Username:', 'kosubmit-portal-lite') . '</label>';
    echo '<input type="text" id="new_staff_username" name="new_staff_username" class="kopor-input" required>';
    echo '</div>';
    echo '<div class="kopor-form-field">';
    echo '<label for="new_staff_email">' . esc_html__('Email:', 'kosubmit-portal-lite') . '</label>';
    echo '<input type="email" id="new_staff_email" name="new_staff_email" class="kopor-input" required>';
    echo '</div>';
    echo '<div class="kopor-form-button">';
    echo '<button type="submit" class="kopor-btn kopor-btn-primary">' . esc_html__('Create Staff', 'kosubmit-portal-lite') . '</button>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    echo '<h4>' . esc_html__('Existing Staff Users', 'kosubmit-portal-lite') . '</h4>';

    $staff_users = get_users([
        'role' => $roles['staff'],
        'orderby' => 'registered',
        'order' => 'DESC'
    ]);

    if (empty($staff_users)) {
        echo '<div class="kopor-empty-state">' . esc_html__('No staff users found. Create one above to get started.', 'kosubmit-portal-lite') . '</div>';
    } else {
        echo '<div class="kopor-staff-users-table-wrapper">';
        echo '<table class="kopor-users-table kopor-staff-table">';
        echo '<thead class="kopor-table-head" style="border-bottom: 2px solid #dee2e6;">';
        echo '<tr>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Username', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Email', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Name', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Assigned Entries', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: center; font-weight: 600; width: 180px;">' . esc_html__('Actions', 'kosubmit-portal-lite') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($staff_users as $staff_user) {
            $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $assigned_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT entry_id) FROM {$wpdb->prefix}frmt_form_entry_meta 
                 WHERE meta_key = %s AND meta_value = %s",
                $kopor_assigned_meta_key,
                $staff_user->user_login
            ));
            
            echo '<tr style="border-bottom: 1px solid #dee2e6;" data-user-id="' . esc_attr($staff_user->ID) . '">';
            echo '<td style="padding: 12px;"><strong>' . esc_html($staff_user->user_login) . '</strong></td>';
            echo '<td style="padding: 12px;">' . esc_html($staff_user->user_email) . '</td>';
            echo '<td style="padding: 12px;">' . esc_html($staff_user->display_name) . '</td>';
            echo '<td style="padding: 12px;"><span class="kopor-count-pill">' . esc_html($assigned_count) . '</span></td>';
            echo '<td style="padding: 12px; text-align: center;">';
            
            echo '<div style="display: flex; gap: 5px; justify-content: center;">';
            
            $staff_nonce = wp_create_nonce('kopor_staff_action');

            echo '<button class="kopor-btn-secondary kopor-btn kopor-btn-sm kopor-delete-staff-btn" 
            data-user-id="' . esc_attr($staff_user->ID) . '" 
            data-username="' . esc_attr($staff_user->user_login) . '" 
            data-assigned-count="' . esc_attr($assigned_count) . '" 
            data-nonce="' . esc_attr($staff_nonce) . '" 
            title="' . esc_attr__('Delete User', 'kosubmit-portal-lite') . '">Delete</button>';

            echo '</div>';
            
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    echo '</div>'; 

    // ============================================
    // SECTION 3: CLIENT USERS (Lite Version)
    // ============================================
    
    echo '<div class="kopor-settings-section kopor-client-users-section">';
    
    echo '<h3 style="margin-top: 0; margin-bottom: 10px;">' . esc_html__('Client Users', 'kosubmit-portal-lite') . '</h3>';
    echo '<p class="description" style="margin-bottom: 15px;">' . esc_html__('View client user information.', 'kosubmit-portal-lite') . '</p>';

    // PRO EXPORT BUTTON
    echo '<div style="margin-bottom: 25px;">';
    if ( has_action('kopor_admin_dashboard_actions') ) {
        do_action('kopor_admin_dashboard_actions');
    } else {
        echo '<button type="button" class="kopor-btn kopor-btn-secondary" disabled style="opacity: 0.6; cursor: not-allowed;" title="' . esc_attr__('Available in Pro version', 'kosubmit-portal-lite') . '">' . esc_html__('Export CSV (Pro)', 'kosubmit-portal-lite') . '</button>';
    }
    echo '</div>';

    $client_users = get_users([
        'role' => $roles['client'],
        'orderby' => 'registered',
        'order' => 'DESC',
        'number' => 50 
    ]);

    $total_clients = count_users();
    $client_count = isset($total_clients['avail_roles'][$roles['client']]) ? intval($total_clients['avail_roles'][$roles['client']]) : 0;

    /* translators: %d: Total number of clients */
    $showing_text = sprintf(esc_html__('Showing 50 of %d total clients.', 'kosubmit-portal-lite'), esc_html($client_count));

    echo '<p style="margin-bottom: 15px;"><strong>' . esc_html__('Total Clients:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($client_count) . ' <span style="color: #6c757d; font-size: 13px;">(' . esc_html__('Showing most recent 50', 'kosubmit-portal-lite') . ')</span></p>';

    if (empty($client_users)) {
        echo '<div class="kopor-empty-state">' . esc_html__('No client users found.', 'kosubmit-portal-lite') . '</div>';
    } else {
        echo '<div class="kopor-client-users-table-wrapper" style="overflow-x: auto;">';
        echo '<table class="kopor-users-table kopor-client-table">';
        echo '<thead class="kopor-table-head" style="border-bottom: 2px solid #dee2e6;">';
        echo '<tr>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Username', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Email', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Name', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Registered', 'kosubmit-portal-lite') . '</th>';
        echo '<th style="padding: 12px; text-align: left; font-weight: 600;">' . esc_html__('Submissions', 'kosubmit-portal-lite') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($client_users as $client_user) {
            $kopor_user_id_meta_key = get_option('kopor_user_id_meta', 'hidden-1');
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $submission_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT entry_id) FROM {$wpdb->prefix}frmt_form_entry_meta 
                 WHERE meta_key = %s AND (meta_value = %s OR meta_value = %s)",
                $kopor_user_id_meta_key,
                $client_user->user_email,
                $client_user->ID
            ));
            
            echo '<tr style="border-bottom: 1px solid #dee2e6;">';
            echo '<td style="padding: 12px;"><strong>' . esc_html($client_user->user_login) . '</strong></td>';
            echo '<td style="padding: 12px;">' . esc_html($client_user->user_email) . '</td>';
            echo '<td style="padding: 12px;">' . esc_html($client_user->display_name) . '</td>';
            echo '<td style="padding: 12px;">' . esc_html(date_i18n(get_option('date_format'), strtotime($client_user->user_registered))) . '</td>';
            echo '<td style="padding: 12px;"><span class="kopor-count-pill">' . esc_html($submission_count) . '</span></td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        
        if ($client_count > 50) {
            echo '<p style="margin-top: 15px; text-align: center; color: #6c757d; font-size: 13px;">' . esc_html($showing_text) . ' <a href="' . esc_url(admin_url('users.php?role=' . $roles['client'])) . '" target="_blank">' . esc_html__('View all in Users menu', 'kosubmit-portal-lite') . '</a></p>';
        }
    }

    echo '</div>'; 

    // PRO ACTION HOOK:
    do_action('kopor_admin_dashboard_settings_extra');

    echo '</div>'; 
    echo '</div>'; 
    
    echo '<div class="kopor-list-sidebar">';
    echo wp_kses_post(kopor_render_sidebar_profile());
    echo wp_kses_post(kopor_render_sidebar_stats());
    echo '</div>'; 
    
    echo '</div>'; 

    return ob_get_clean();
}