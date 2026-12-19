<?php
/**
 * kosubmit portal lite - Notification Handler
 * Centralized notification system for all portal events
 * Version: 13.2.0 (Compliant)
 */

// Exit if accessed directly
defined('ABSPATH') || die;

function kopor_send_notification($notification_type, $data = []) {
    
    // LITE: Master Switch Check Only
    $global_enabled = get_option('kopor_notifications_enabled', true);
    if (!$global_enabled) {
        return false;
    }
    
    $result = false;
    switch ($notification_type) {
        case 'staff_created':
            $result = kopor_notify_staff_created($data);
            break;
        case 'document_requested':
            $result = kopor_notify_document_requested($data);
            break;
        case 'final_document_uploaded':
            $result = kopor_notify_final_document_uploaded($data);
            break;
        case 'client_document_uploaded':
            $result = kopor_notify_client_document_uploaded($data);
            break;
        case 'status_updated':
            $result = kopor_notify_status_updated($data);
            break;
        case 'entry_assigned':
            $result = kopor_notify_entry_assigned($data);
            break;
        case 'staff_note_added':
            $result = kopor_notify_staff_note_added($data);
            break;
        case 'submission_received':
            $result = kopor_notify_submission_received($data);
            break;
        case 'staff_reassigned':
            $result = kopor_notify_staff_reassigned($data);
            break;
        case 'staff_note_deleted':
            $result = kopor_notify_staff_note_deleted($data);
            break;
        case 'doc_request_deleted':
            $result = kopor_notify_doc_request_deleted($data);
            break;
        case 'document_deleted':
            $result = kopor_notify_document_deleted($data);
            break;
        default:
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('kopor Notification ERROR: Unknown type ' . sanitize_text_field($notification_type));
            }
            return false;
    }
    
    return $result;
}

function kopor_notify_document_requested($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $request_message = isset($data['request_message']) ? sanitize_textarea_field($data['request_message']) : '';
    $requested_by = isset($data['requested_by']) ? sanitize_text_field($data['requested_by']) : '';
    
    if (!$entry_id) return false;
    
    $client_email = kopor_get_client_email_from_entry($entry_id);
    if (!$client_email) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    $subject = kopor_get_notification_subject('document_requested', $entry_details);
    $message = kopor_get_notification_template('document_requested', [
        'client_name' => $entry_details['client_name'],
        'entry_id' => $entry_id,
        'form_name' => $entry_details['form_name'],
        'request_message' => $request_message,
        'requested_by' => $requested_by,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    return kopor_send_email($client_email, $subject, $message);
}

function kopor_notify_final_document_uploaded($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    if (!$entry_id) return false;
    
    $client_email = kopor_get_client_email_from_entry($entry_id);
    if (!$client_email) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    $subject = kopor_get_notification_subject('final_document_uploaded', $entry_details);
    $message = kopor_get_notification_template('final_document_uploaded', [
        'client_name' => $entry_details['client_name'],
        'entry_id' => $entry_id,
        'form_name' => $entry_details['form_name'],
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    return kopor_send_email($client_email, $subject, $message);
}

function kopor_notify_client_document_uploaded($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $is_response_to_request = isset($data['is_response_to_request']) ? (bool) $data['is_response_to_request'] : false;
    if (!$entry_id) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    $recipients = [];
    if (!empty($entry_details['assigned_staff'])) {
        // Send to Assigned Staff
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        if ($staff_user) $recipients[] = $staff_user->user_email;
    } else {
        // Fallback: Send to Portal Admin ONLY if unassigned
        $recipients = array_merge($recipients, kopor_get_portal_admin_emails());
    }
    
    $recipients = array_unique($recipients); 
    if (empty($recipients)) return false;
    
    $subject = kopor_get_notification_subject('client_document_uploaded', $entry_details);
    $message = kopor_get_notification_template('client_document_uploaded', [
        'client_name' => $entry_details['client_name'],
        'entry_id' => $entry_id,
        'form_name' => $entry_details['form_name'],
        'is_response' => $is_response_to_request,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_status_updated($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $old_status = isset($data['old_status']) ? sanitize_text_field($data['old_status']) : '';
    $new_status = isset($data['new_status']) ? sanitize_text_field($data['new_status']) : '';
    $changed_by = isset($data['changed_by']) ? sanitize_text_field($data['changed_by']) : '';
    if (!$entry_id || !$new_status) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    $all_statuses = kopor_get_submission_statuses($entry_details['form_id']);
    
    $recipients = [];
    // Always send to Client
    $client_email = kopor_get_client_email_from_entry($entry_id);
    if ($client_email) $recipients[] = $client_email;
    
    if (!empty($entry_details['assigned_staff'])) {
        // Send to Assigned Staff
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        if ($staff_user) $recipients[] = $staff_user->user_email;
    } else {
        // Fallback: Send to Portal Admin ONLY if unassigned
        $recipients = array_merge($recipients, kopor_get_portal_admin_emails());
    }
    
    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;
    
    $subject = kopor_get_notification_subject('status_updated', $entry_details);
    $message = kopor_get_notification_template('status_updated', [
        'entry_id' => $entry_id,
        'form_name' => $entry_details['form_name'],
        'old_status' => $all_statuses[$old_status] ?? $old_status,
        'new_status' => $all_statuses[$new_status] ?? $new_status,
        'changed_by' => $changed_by,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_entry_assigned($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $staff_login = isset($data['staff_login']) ? sanitize_text_field($data['staff_login']) : '';
    
    if (!$entry_id || !$staff_login) return false;
    
    $staff_user = get_user_by('login', $staff_login);
    if (!$staff_user) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    $subject = kopor_get_notification_subject('entry_assigned', $entry_details);
    $message = kopor_get_notification_template('entry_assigned', [
        'staff_name' => $staff_user->display_name,
        'entry_id' => $entry_id,
        'client_name' => $entry_details['client_name'],
        'form_name' => $entry_details['form_name'],
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    return kopor_send_email($staff_user->user_email, $subject, $message);
}

function kopor_notify_staff_note_added($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $note_author = isset($data['note_author']) ? sanitize_text_field($data['note_author']) : '';
    $note_text = isset($data['note_text']) ? sanitize_textarea_field($data['note_text']) : '';
    if (!$entry_id) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    $recipients = [];
    if (!empty($entry_details['assigned_staff'])) {
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        // Only send if the assigned staff didn't write the note themselves
        if ($staff_user && $staff_user->user_login !== $note_author) {
            $recipients[] = $staff_user->user_email;
        }
    } else {
        // Fallback: Send to Portal Admin if unassigned
        $admin_emails = kopor_get_portal_admin_emails();
        $author_user = get_user_by('login', $note_author);
        if ($author_user) {
            $admin_emails = array_diff($admin_emails, [$author_user->user_email]);
        }
        $recipients = array_merge($recipients, $admin_emails);
    }
    
    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;
    
    $subject = kopor_get_notification_subject('staff_note_added', $entry_details);
    $message = kopor_get_notification_template('staff_note_added', [
        'entry_id' => $entry_id,
        'note_author' => get_userdata(get_current_user_id())->display_name,
        'note_excerpt' => wp_trim_words($note_text, 15),
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_submission_received($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    if (!$entry_id) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);
    
    // Only send to Portal Admin. Client is handled by Forminator.
    $recipients = kopor_get_portal_admin_emails();
    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;
    
    $subject = kopor_get_notification_subject('submission_received', $entry_details);
    $message = kopor_get_notification_template('submission_received', [
        'client_name' => $entry_details['client_name'],
        'entry_id' => $entry_id,
        'form_name' => $entry_details['form_name'],
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_staff_reassigned($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $old_staff = isset($data['old_staff']) ? sanitize_text_field($data['old_staff']) : '';
    $new_staff = isset($data['new_staff']) ? sanitize_text_field($data['new_staff']) : '';
    
    if (!$entry_id || !$new_staff) return false;
    
    $entry_details = kopor_get_entry_basic_info($entry_id);
    
    if ($old_staff) {
        $old_user = get_user_by('login', $old_staff);
        if ($old_user) {
            $subject = esc_html__('Entry Unassigned:', 'kosubmit-portal-lite') . ' ' . $entry_details['form_name'] . ' #' . $entry_id;
            // Using 'staff_reassigned' template key
            $message = kopor_get_notification_template('staff_reassigned', [
                'staff_name' => $old_user->display_name,
                'entry_id' => $entry_id,
                'form_name' => $entry_details['form_name'],
                'portal_url' => site_url('/portal'),
                'date' => date_i18n(get_option('date_format'))
            ]);
            kopor_send_email($old_user->user_email, $subject, $message);
        }
    }
    
    return kopor_notify_entry_assigned([
        'entry_id' => $entry_id,
        'staff_login' => $new_staff
    ]);
}

function kopor_notify_staff_created($data) {
    $user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;
    $username = isset($data['username']) ? sanitize_user($data['username']) : '';
    $password = isset($data['password']) ? $data['password'] : ''; 
    $user_email = isset($data['user_email']) ? sanitize_email($data['user_email']) : '';
    
    if (!$user_id || !$user_email) return false;
    
    $login_url = get_option('kopor_login_url', wp_login_url());
    $portal_url = site_url('/portal');
    
    $subject = kopor_get_notification_subject('staff_created', ['username' => $username]);
    $message = kopor_get_notification_template('staff_created', [
        'username' => $username,
        'password' => $password,
        'login_url' => $login_url,
        'portal_url' => $portal_url,
        'site_name' => get_bloginfo('name'),
        'date' => date_i18n(get_option('date_format'))
    ]);
    
    return kopor_send_email($user_email, $subject, $message);
}

function kopor_notify_doc_request_deleted($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $deleted_by = isset($data['deleted_by']) ? sanitize_text_field($data['deleted_by']) : 'Unknown';
    if (!$entry_id) return false;

    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);

    $recipients = [];
    if (!empty($entry_details['assigned_staff'])) {
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        if ($staff_user) $recipients[] = $staff_user->user_email;
    } else {
        $recipients = array_merge($recipients, kopor_get_portal_admin_emails());
    }

    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;

    $subject = kopor_get_notification_subject('doc_request_deleted', $entry_details);
    $message = kopor_get_notification_template('doc_request_deleted', [
        'deleted_by' => $deleted_by,
        'entry_id' => $entry_id,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);

    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_document_deleted($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $deleted_by = isset($data['deleted_by']) ? sanitize_text_field($data['deleted_by']) : 'Unknown';
    if (!$entry_id) return false;

    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);

    $recipients = [];
    if (!empty($entry_details['assigned_staff'])) {
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        if ($staff_user) $recipients[] = $staff_user->user_email;
    } else {
        $recipients = array_merge($recipients, kopor_get_portal_admin_emails());
    }

    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;

    $subject = kopor_get_notification_subject('document_deleted', $entry_details);
    $message = kopor_get_notification_template('document_deleted', [
        'deleted_by' => $deleted_by,
        'entry_id' => $entry_id,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);

    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

function kopor_notify_staff_note_deleted($data) {
    $entry_id = isset($data['entry_id']) ? intval($data['entry_id']) : 0;
    $deleted_by = isset($data['deleted_by']) ? sanitize_text_field($data['deleted_by']) : 'Unknown';
    if (!$entry_id) return false;

    $entry_details = kopor_get_entry_basic_info($entry_id);
    $portal_url = kopor_get_entry_portal_url($entry_id);

    $recipients = [];
    if (!empty($entry_details['assigned_staff'])) {
        $staff_user = get_user_by('login', $entry_details['assigned_staff']);
        if ($staff_user) $recipients[] = $staff_user->user_email;
    } else {
        $recipients = array_merge($recipients, kopor_get_portal_admin_emails());
    }

    $recipients = array_unique($recipients);
    if (empty($recipients)) return false;

    $subject = kopor_get_notification_subject('staff_note_deleted', $entry_details);
    $message = kopor_get_notification_template('staff_note_deleted', [
        'deleted_by' => $deleted_by,
        'entry_id' => $entry_id,
        'portal_url' => $portal_url,
        'date' => date_i18n(get_option('date_format'))
    ]);

    $success = true;
    foreach ($recipients as $email) {
        if (!kopor_send_email($email, $subject, $message)) $success = false;
    }
    return $success;
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function kopor_get_client_email_from_entry($entry_id) {
    global $wpdb;
    
    $kopor_user_id_meta_key = get_option('kopor_user_id_meta', 'hidden-1');
    $kopor_user_email_meta_key = get_option('kopor_user_email_meta', 'email-1');
    
    // Primary Check: Try the User ID Meta Key (Hidden field for logged-in users)
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $user_identifier = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d AND meta_key = %s",
        $entry_id,
        $kopor_user_id_meta_key
    ));
    
    // Fallback Check: If hidden field is empty (Guest), try the User Email Meta Key
    if (empty($user_identifier) && !empty($kopor_user_email_meta_key)) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $user_identifier = $wpdb->get_var($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
             WHERE entry_id = %d AND meta_key = %s",
            $entry_id,
            $kopor_user_email_meta_key
        ));
    }
    
    if (filter_var($user_identifier, FILTER_VALIDATE_EMAIL)) {
        return $user_identifier;
    } else {
        $user = get_userdata($user_identifier);
        return $user ? $user->user_email : false;
    }
}

function kopor_get_entry_basic_info($entry_id) {
    global $wpdb;
    
    $kopor_client_meta_key = get_option('kopor_client_name_meta', 'name-1');
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
    $kopor_status_meta_key = get_option('kopor_submission_status_meta', 'submission_status');
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $entry_data = $wpdb->get_row($wpdb->prepare(
        "SELECT form_id, date_created FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d",
        $entry_id
    ));
    
    if (!$entry_data) return [];
    
    $form = null;
    if (class_exists('Forminator_API')) {
        $form = Forminator_API::get_form($entry_data->form_id);
    }
    $form_name = $form && isset($form->settings['formName']) ? $form->settings['formName'] : 'Form #' . $entry_data->form_id;
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $client_name = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s",
        $entry_id, $kopor_client_meta_key
    ));
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $assigned_staff = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s",
        $entry_id, $kopor_assigned_meta_key
    ));
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $current_status = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s",
        $entry_id, $kopor_status_meta_key
    ));
    
    return [
        'entry_id' => $entry_id,
        'form_id' => $entry_data->form_id,
        'form_name' => $form_name,
        'client_name' => $client_name ?: esc_html__('Unknown Client', 'kosubmit-portal-lite'),
        'assigned_staff' => $assigned_staff ?: '',
        'current_status' => $current_status ?: kopor_get_default_submission_status($entry_data->form_id),
        'date_created' => $entry_data->date_created
    ];
}

function kopor_get_entry_portal_url($entry_id) {
    $portal_page_id = get_option('kopor_portal_page_id');
    
    if ($portal_page_id) {
        $base_url = get_permalink($portal_page_id);
    } else {
        $base_url = site_url('/portal');
    }
    
    return add_query_arg('entry_id', $entry_id, $base_url);
}

function kopor_get_portal_admin_emails() {
    $roles = kopor_get_portal_roles();
    
    // Only fetch users who explicitly have the Portal Admin role
    $admins = get_users([
        'role' => $roles['admin'],
        'fields' => ['user_email']
    ]);
    
    return wp_list_pluck($admins, 'user_email');
}

/**
 * Helper to force HTML content type
 */
function kopor_force_html_email_type() {
    return 'text/html';
}

function kopor_send_email($to, $subject, $message) {
    // LITE: Hardcoded defaults to ensure delivery without custom branding settings
    $from_name = sanitize_text_field(get_bloginfo('name'));
    $from_email = sanitize_email(get_option('admin_email'));
    
    $headers = [
        'From: ' . $from_name . ' <' . $from_email . '>'
    ];
    
    // Add filter to ensure WordPress doesn't override and send as text/plain
    add_filter('wp_mail_content_type', 'kopor_force_html_email_type');
    
    $result = wp_mail($to, $subject, $message, $headers);
    
    // Clean up filter immediately after sending
    remove_filter('wp_mail_content_type', 'kopor_force_html_email_type');
    
    return $result;
}