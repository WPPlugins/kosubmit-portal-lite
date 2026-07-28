<?php
/**
 * kosubmit portal lite - Notification Triggers
 * Hooks that trigger notifications at appropriate events
 * Version: 12.1.9
 */

// Exit if accessed directly
defined('ABSPATH') || die;

add_action('kopor_after_document_request_saved', 'kopor_trigger_document_request_notification', 10, 3);

function kopor_trigger_document_request_notification($entry_id, $request_text, $author_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Document Request - Entry: ' . intval($entry_id));
    }
    
    $author = get_userdata($author_id);
    
    kopor_send_notification('document_requested', [
        'entry_id' => $entry_id,
        'request_message' => $request_text,
        'requested_by' => $author ? $author->display_name : 'Staff'
    ]);
}

add_action('forminator_custom_form_submit_before_set_fields', 'kopor_trigger_final_document_notification', 20, 3);

function kopor_trigger_final_document_notification($entry, $form_id, $field_data_array) {
    $final_form_id = get_option('kopor_upload_final_form_id');
    
    if (intval($form_id) !== intval($final_form_id)) {
        return;
    }
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    $parent_entry_id = null;
    
    foreach ($field_data_array as $field) {
        if (isset($field['name']) && $field['name'] === $kopor_submission_id_meta_key) {
            $parent_entry_id = intval($field['value']);
            break;
        }
    }
    
    if ($parent_entry_id) {
        kopor_send_notification('final_document_uploaded', [
            'entry_id' => $parent_entry_id
        ]);
    }
}

add_action('forminator_custom_form_submit_before_set_fields', 'kopor_trigger_client_document_notification', 20, 3);

function kopor_trigger_client_document_notification($entry, $form_id, $field_data_array) {
    $client_docs_form_id = get_option('kopor_upload_client_docs_form_id');
    
    if (intval($form_id) !== intval($client_docs_form_id)) {
        return;
    }
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    $parent_entry_id = null;
    
    foreach ($field_data_array as $field) {
        if (isset($field['name']) && $field['name'] === $kopor_submission_id_meta_key) {
            $parent_entry_id = intval($field['value']);
            break;
        }
    }
    
    if ($parent_entry_id) {
        $is_response = kopor_has_pending_document_requests($parent_entry_id);
        
        kopor_send_notification('client_document_uploaded', [
            'entry_id' => $parent_entry_id,
            'is_response_to_request' => $is_response
        ]);
    }
}

function kopor_has_pending_document_requests($entry_id) {
    global $wpdb;
    
    $request_pattern = $wpdb->esc_like('kopor_doc_request_') . '%';
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $requests = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d AND meta_key LIKE %s",
        intval($entry_id),
        $request_pattern
    ));
    
    return ($requests > 0);
}

add_action('kopor_after_status_updated', 'kopor_trigger_status_update_notification', 10, 4);

function kopor_trigger_status_update_notification($entry_id, $old_status, $new_status, $changed_by_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Status Update - Entry: ' . intval($entry_id));
    }
    
    $changed_by_user = get_userdata($changed_by_id);
    $changed_by = $changed_by_user ? $changed_by_user->display_name : 'System';
    
    kopor_send_notification('status_updated', [
        'entry_id' => $entry_id,
        'old_status' => $old_status,
        'new_status' => $new_status,
        'changed_by' => $changed_by
    ]);
}

add_action('kopor_after_entry_assigned', 'kopor_trigger_entry_assigned_notification', 10, 3);

function kopor_trigger_entry_assigned_notification($entry_id, $old_staff, $new_staff) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Entry Assignment - Entry: ' . intval($entry_id));
    }
    
    if ($old_staff && $old_staff !== $new_staff) {
        kopor_send_notification('staff_reassigned', [
            'entry_id' => $entry_id,
            'old_staff' => $old_staff,
            'new_staff' => $new_staff
        ]);
    } else {
        kopor_send_notification('entry_assigned', [
            'entry_id' => $entry_id,
            'staff_login' => $new_staff
        ]);
    }
}

add_action('kopor_after_staff_note_added', 'kopor_trigger_staff_note_notification', 10, 3);

function kopor_trigger_staff_note_notification($entry_id, $note_text, $author_id) {
    $author = get_userdata($author_id);
    
    kopor_send_notification('staff_note_added', [
        'entry_id' => $entry_id,
        'note_text' => $note_text,
        'note_author' => $author ? $author->user_login : 'unknown'
    ]);
}

add_action('forminator_custom_form_submit_before_set_fields', 'kopor_trigger_submission_received_notification', 30, 3);

function kopor_trigger_submission_received_notification($entry, $form_id, $field_data_array) {
    if (!function_exists('kopor_is_main_form') || !kopor_is_main_form($form_id)) {
        return;
    }
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    foreach ($field_data_array as $field) {
        if (isset($field['name']) && $field['name'] === $kopor_submission_id_meta_key && !empty($field['value'])) {
            return;
        }
    }
}

add_action('forminator_custom_form_after_save_entry', 'kopor_trigger_submission_confirmation_after_save', 10, 2);

function kopor_trigger_submission_confirmation_after_save($form_id, $response) {
    if (!function_exists('kopor_is_main_form') || !kopor_is_main_form($form_id)) {
        return;
    }
    
    if (!isset($response['entry_id'])) {
        return;
    }
    
    $entry_id = $response['entry_id'];
    
    if (function_exists('kopor_is_secondary_entry') && kopor_is_secondary_entry($entry_id)) {
        return;
    }
    
    kopor_send_notification('submission_received', [
        'entry_id' => $entry_id
    ]);
}

add_action('kopor_after_staff_note_deleted', 'kopor_trigger_staff_note_deleted_notification', 10, 3);

function kopor_trigger_staff_note_deleted_notification($entry_id, $note_meta_key, $deleted_by_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Staff Note Deleted - Entry: ' . intval($entry_id));
    }
    
    $deleted_by = get_userdata($deleted_by_id);
    
    kopor_send_notification('staff_note_deleted', [
        'entry_id' => $entry_id,
        'deleted_by' => $deleted_by ? $deleted_by->display_name : 'Unknown'
    ]);
}

add_action('kopor_after_doc_request_deleted', 'kopor_trigger_doc_request_deleted_notification', 10, 3);

function kopor_trigger_doc_request_deleted_notification($entry_id, $request_meta_key, $deleted_by_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Doc Request Deleted - Entry: ' . intval($entry_id));
    }
    
    $deleted_by = get_userdata($deleted_by_id);
    
    kopor_send_notification('doc_request_deleted', [
        'entry_id' => $entry_id,
        'deleted_by' => $deleted_by ? $deleted_by->display_name : 'Unknown'
    ]);
}

add_action('kopor_after_document_deleted', 'kopor_trigger_document_deleted_notification', 10, 3);

function kopor_trigger_document_deleted_notification($entry_id, $document_entry_id, $deleted_by_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('kopor Trigger: Document Deleted - Entry: ' . intval($entry_id));
    }
    
    $deleted_by = get_userdata($deleted_by_id);
    
    kopor_send_notification('document_deleted', [
        'entry_id' => $entry_id,
        'document_entry_id' => $document_entry_id,
        'deleted_by' => $deleted_by ? $deleted_by->display_name : 'Unknown'
    ]);
}