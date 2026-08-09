<?php
/**
 * kosubmit portal lite - Submission Tracker
 * Version: 13.0.1 (Compliant)
 * Core logic for tracking statuses, notes, document requests, and file linkage.
 */

// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

if ( ! defined( 'KOPOR_STATUS_META' ) ) {
    define('KOPOR_STATUS_META', 'submission_status'); 
}

function kopor_get_submission_statuses() {
    return [
        'new_application'             => esc_html__('New Application - Pending Invoice (0%)', 'kosubmit-portal-lite'),
        'invoice_issued'              => esc_html__('Invoice Issued - Pending Payment (10%)', 'kosubmit-portal-lite'),
        'payment_received'            => esc_html__('Payment Received - Processing (25%)', 'kosubmit-portal-lite'),
        'in_process'                  => esc_html__('Documents In Process (50%)', 'kosubmit-portal-lite'),
        'awaiting_client_docs'        => esc_html__('Awaiting Client Documents (60%)', 'kosubmit-portal-lite'),
        'docs_under_review'           => esc_html__('Documents Under Review (70%)', 'kosubmit-portal-lite'),
        'awaiting_client_review'      => esc_html__('Awaiting Client Review/Sign (80%)', 'kosubmit-portal-lite'),
        'final_review'                => esc_html__('Final Internal Review (90%)', 'kosubmit-portal-lite'),
        'complete'                    => esc_html__('Complete (100%)', 'kosubmit-portal-lite'),
        'on_hold'                     => esc_html__('On Hold', 'kosubmit-portal-lite'),
        'cancelled'                   => esc_html__('Cancelled', 'kosubmit-portal-lite')
    ];
}

function kopor_get_entry_status($entry_id) {
    global $wpdb;

    if (!is_numeric($entry_id) || $entry_id <= 0) {
        return 'error';
    }

    $entry_id = intval($entry_id);
    
    // Fetch form ID to get the correct meta key
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $form_id = $wpdb->get_var($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $entry_id));
    $status_key = kopor_get_form_meta_key($form_id, 'kopor_submission_status_meta');

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $status_meta = $wpdb->get_var( $wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d AND meta_key = %s",
        $entry_id,
        $status_key
    ) );
    
    return !empty($status_meta) ? sanitize_text_field($status_meta) : 'new_application';
}

function kopor_update_entry_status($entry_id, $new_status) {
    global $wpdb;
    
    if (!is_numeric($entry_id) || $entry_id <= 0) {
        return false;
    }
    
    $entry_id = intval($entry_id);
    
    $valid_statuses = array_keys(kopor_get_submission_statuses());
    if (!in_array($new_status, $valid_statuses)) {
        return false;
    }
    
    // Fetch form ID to get the correct meta key
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $form_id = $wpdb->get_var($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $entry_id));
    $status_key = kopor_get_form_meta_key($form_id, 'kopor_submission_status_meta');
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT meta_id FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d AND meta_key = %s",
        $entry_id,
        $status_key
    ));
    
    if ($existing) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->update(
            "{$wpdb->prefix}frmt_form_entry_meta",
            ['meta_value' => sanitize_text_field($new_status)],
            ['entry_id' => $entry_id, 'meta_key' => $status_key],
            ['%s'],
            ['%d', '%s']
        );
    } else {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->insert(
            "{$wpdb->prefix}frmt_form_entry_meta",
            [
                'entry_id' => $entry_id,
                'meta_key' => $status_key,
                'meta_value' => sanitize_text_field($new_status)
            ],
            ['%d', '%s', '%s']
        );
    }
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log(sprintf(
            'KP Status Update - Entry: %d, Status: %s, Method: %s, Result: %s',
            $entry_id,
            $new_status,
            $existing ? 'UPDATE' : 'INSERT',
            $result !== false ? 'SUCCESS' : 'FAILED'
        ));
    }
    
    return $result !== false;
}

add_action('init', 'kopor_register_portal_documents_cpt');
function kopor_register_portal_documents_cpt() {
    $labels = [
        'name'               => esc_html__('Portal Documents', 'kosubmit-portal-lite'),
        'singular_name'      => esc_html__('Portal Document', 'kosubmit-portal-lite'),
        'menu_name'          => esc_html__('Portal Docs', 'kosubmit-portal-lite'),
        'add_new'            => esc_html__('Add New Document', 'kosubmit-portal-lite'),
        'add_new_item'       => esc_html__('Add New Portal Document', 'kosubmit-portal-lite'),
    ];
    $args = [
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => current_user_can('manage_options'),
        'show_in_menu'       => false, 
        'capability_type'    => 'post',
        'supports'           => ['title', 'editor', 'custom-fields'],
        'has_archive'        => false,
        'rewrite'            => ['slug' => 'kopor-documents'],
        'exclude_from_search'=> true,
        'publicly_queryable' => false,
        'show_in_rest'       => false, 
    ];
    register_post_type('kopor_document', $args);
}

add_action('add_meta_boxes', 'kopor_add_document_meta_boxes');
function kopor_add_document_meta_boxes() {
    add_meta_box(
        'kopor_document_linkage',
        esc_html__('Submission Linkage', 'kosubmit-portal-lite'),
        'kopor_render_document_linkage_meta_box',
        'kopor_document',
        'side',
        'high'
    );
}

function kopor_render_document_linkage_meta_box($post) {
    $entry_id = get_post_meta($post->ID, 'kopor_entry_id_link', true);
    $attachment_id = get_post_meta($post->ID, 'kopor_document_attachment_id', true);
    $doc_type = get_post_meta($post->ID, 'kopor_document_type', true);
    
    echo '<p><strong>' . esc_html__('Linked Entry ID:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($entry_id ?: 'N/A') . '</p>';
    echo '<p><strong>' . esc_html__('Attachment ID:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($attachment_id ?: 'N/A') . '</p>';
    echo '<p><strong>' . esc_html__('Document Type:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($doc_type ?: 'N/A') . '</p>';
    
    if ($entry_id) {
        $portal_url = add_query_arg('entry_id', $entry_id, site_url('/portal'));
        echo '<p><a href="' . esc_url($portal_url) . '" class="kopor-btn kopor-btn-primary" target="_blank">' . esc_html__('View Entry Detail', 'kosubmit-portal-lite') . '</a></p>';
    }
}

function kopor_add_staff_note($entry_id, $note_text, $author_id) {
    global $wpdb;
    
    $meta_key = 'kopor_staff_note_' . time(); 
    $note_data = array(
        'author_id' => $author_id,
        'author_name' => get_userdata($author_id)->display_name,
        'timestamp' => current_time('mysql'),
        'note' => sanitize_textarea_field($note_text)
    );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    return $wpdb->insert(
        "{$wpdb->prefix}frmt_form_entry_meta",
        array(
            'entry_id' => $entry_id,
            'meta_key' => $meta_key,
            'meta_value' => maybe_serialize($note_data)
        ),
        array('%d', '%s', '%s')
    );
}

function kopor_get_staff_notes($entry_id, $force_refresh = false) {
    global $wpdb;
    
    if (!$force_refresh) {
        $cached = wp_cache_get($entry_id, 'kopor_entry_notes');
        if ($cached !== false) {
            return $cached;
        }
    }
    
    $note_pattern = $wpdb->esc_like('kopor_staff_note_') . '%';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $notes = $wpdb->get_results($wpdb->prepare(
    "SELECT meta_key, meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
     WHERE entry_id = %d AND meta_key LIKE %s
     ORDER BY meta_key ASC",
    intval($entry_id),
    $note_pattern
    ));
    
    $notes_array = array();
    foreach ($notes as $note) {
        $note_data = maybe_unserialize($note->meta_value);
        if (is_array($note_data)) {
            $note_data['meta_key'] = $note->meta_key;
            $notes_array[] = $note_data;
        }
    }
    
    wp_cache_set($entry_id, $notes_array, 'kopor_entry_notes', 300);
    
    return $notes_array;
}

function kopor_add_document_request($entry_id, $request_text, $author_id) {
    global $wpdb;
    
    if (!$entry_id || !$request_text || !$author_id) {
        return false;
    }
    
    $user = get_userdata($author_id);
    if (!$user) {
        return false;
    }
    
    $meta_key = 'kopor_doc_request_' . time(); 
    $request_data = array(
        'author_id' => $author_id,
        'author_name' => $user->display_name,
        'timestamp' => current_time('mysql'),
        'request' => sanitize_textarea_field($request_text)
    );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $result = $wpdb->insert(
        "{$wpdb->prefix}frmt_form_entry_meta",
        array(
            'entry_id' => $entry_id,
            'meta_key' => $meta_key,
            'meta_value' => maybe_serialize($request_data)
        ),
        array('%d', '%s', '%s')
    );
    
    return $result;
}

function kopor_get_document_requests($entry_id, $force_refresh = false) {
    global $wpdb;
    
    if (!$entry_id) {
        return array();
    }
    
    if (!$force_refresh) {
        $cached = wp_cache_get($entry_id, 'kopor_entry_doc_requests');
        if ($cached !== false) {
            return $cached;
        }
    }
    
    $request_pattern = $wpdb->esc_like('kopor_doc_request_') . '%';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $requests = $wpdb->get_results($wpdb->prepare(
    "SELECT meta_key, meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
     WHERE entry_id = %d AND meta_key LIKE %s
     ORDER BY meta_key ASC",
    intval($entry_id),
    $request_pattern
    ));
    
    $requests_array = array();
    foreach ($requests as $request) {
        $request_data = maybe_unserialize($request->meta_value);
        if (is_array($request_data)) {
            $request_data['meta_key'] = $request->meta_key;
            $requests_array[] = $request_data;
        }
    }
    
    wp_cache_set($entry_id, $requests_array, 'kopor_entry_doc_requests', 300);
    
    return $requests_array;
}

add_action('forminator_custom_form_submit_before_set_fields', 'kopor_auto_update_status_on_client_upload', 10, 3);

function kopor_auto_update_status_on_client_upload($entry, $form_id, $field_data_array) {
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
        kopor_update_entry_status($parent_entry_id, 'docs_under_review');
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('KP: Client uploaded docs for entry #' . $parent_entry_id . ' - Status updated to docs_under_review');
        }
    }
}