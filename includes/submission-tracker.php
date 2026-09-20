<?php
/**
 * kosubmit portal lite - Submission Tracker
 * Version: 13.1.0 (Compliant)
 * Core logic for tracking statuses, notes, document requests, and file linkage.
 */

// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

if ( ! defined( 'KOPOR_STATUS_META' ) ) {
    define('KOPOR_STATUS_META', 'submission_status'); 
}

function kopor_get_submission_statuses($form_id = null) {
    // Allow Pro to override statuses based on specific form_id
    $pro_statuses = apply_filters('kopor_get_custom_statuses', false, $form_id);
    if ($pro_statuses !== false && is_array($pro_statuses)) {
        return $pro_statuses;
    }

    $saved_json = get_option('kopor_custom_statuses_json', '');
    $statuses = json_decode($saved_json, true);
    
    $status_map = [];
    if (is_array($statuses) && !empty($statuses)) {
        foreach ($statuses as $status) {
            if (!empty($status['slug']) && !empty($status['label'])) {
                $status_map[$status['slug']] = $status['label'];
            }
        }
    }
    
    // Fallback if the user somehow deleted all statuses
    if (empty($status_map)) {
        $status_map = [
            'new' => esc_html__('New', 'kosubmit-portal-lite'),
            'in_process'      => esc_html__('In Process', 'kosubmit-portal-lite'),
            'complete'        => esc_html__('Complete', 'kosubmit-portal-lite')
        ];
    }
    
    return $status_map;
}

function kopor_get_default_submission_status($form_id = null) {
    // Allow Pro to override default status based on specific form_id
    $pro_default = apply_filters('kopor_get_default_status', false, $form_id);
    if ($pro_default !== false) {
        return $pro_default;
    }

    $saved_json = get_option('kopor_custom_statuses_json', '');
    $statuses = json_decode($saved_json, true);
    
    if (is_array($statuses) && !empty($statuses)) {
        foreach ($statuses as $status) {
            if (!empty($status['is_default'])) {
                return $status['slug'];
            }
        }
        // If none marked as default, return the very first one
        return $statuses[0]['slug'];
    }
    return 'new';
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
    
    return !empty($status_meta) ? sanitize_text_field($status_meta) : kopor_get_default_submission_status($form_id);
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

function kopor_render_status_badge($status_slug, $form_id = null, $compact = false) {
    $statuses = kopor_get_submission_statuses($form_id);
    $label = isset($statuses[$status_slug]) ? $statuses[$status_slug] : esc_html__('Unknown', 'kosubmit-portal-lite');
    
    $display_label = $label;
    if ($compact) {
        // Automatically extract percentage like "(50%)" if present
        preg_match('/\(([\d]+%)\)/', $label, $matches);
        $display_label = !empty($matches[1]) ? $matches[1] : $label;
    }
    
    // Allow Pro to inject inline CSS variables (--badge-bg, --badge-color)
    $custom_style = apply_filters('kopor_status_badge_style', '', $status_slug, $form_id);
    
    $compact_class = $compact ? ' kopor-badge-compact' : '';
    
    return sprintf(
        '<span class="kopor-status-badge%s kopor-status-%s" %s title="%s">%s</span>',
        $compact_class,
        esc_attr($status_slug),
        $custom_style,
        esc_attr($label),
        esc_html($display_label)
    );
}

function kopor_get_all_active_statuses() {
    $monitored_forms = kopor_get_monitored_form_ids();
    $monitored_forms = array_map('intval', array_filter($monitored_forms));
    
    if (empty($monitored_forms)) {
        return kopor_get_submission_statuses();
    }

    $merged_statuses = [];
    foreach ($monitored_forms as $form_id) {
        $form_statuses = kopor_get_submission_statuses($form_id);
        foreach ($form_statuses as $slug => $label) {
            // Merge uniquely so we don't get duplicate dropdown options
            if (!isset($merged_statuses[$slug])) {
                $merged_statuses[$slug] = $label;
            }
        }
    }
    return $merged_statuses;
}