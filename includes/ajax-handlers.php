<?php
/**
 * kosubmit portal lite - AJAX Handlers
 * Version: 13.2.0 (Compliant)
 * Handles all frontend and backend AJAX requests for the Lite version.
 */

// Exit if accessed directly (Security Fix)
defined( 'ABSPATH' ) || die; 

/**
 * Comprehensive Cache Purging
 */
if (!function_exists('kopor_purge_entry_cache')) {
    function kopor_purge_entry_cache($entry_id) {
        if (!$entry_id) return;
        $entry_id = intval($entry_id);

        // 1. Clear Database Object Caches
        wp_cache_delete($entry_id, 'kopor_entry_notes');
        wp_cache_delete($entry_id, 'kopor_entry_doc_requests');
        wp_cache_delete('entry_' . $entry_id, 'kopor_entries');
        delete_transient('kopor_entry_notes_' . $entry_id);
        delete_transient('kopor_entry_doc_requests_' . $entry_id);
        
        // 2. Clear Page HTML Caches (Fixes the Dashboard List View)
        $portal_page_id = get_option('kopor_portal_page_id');
        
        if ( $portal_page_id ) {
            clean_post_cache($portal_page_id); 
            $entry_url = add_query_arg('entry_id', $entry_id, get_permalink($portal_page_id));
        } else {
            $portal_page = get_page_by_path('portal');
            if ($portal_page) {
                clean_post_cache($portal_page->ID); 
                $entry_url = add_query_arg('entry_id', $entry_id, get_permalink($portal_page->ID));
            } else {
                $entry_url = '';
            }
        }
        
        if ( ! empty( $entry_url ) ) {
            do_action('kopor_entry_updated', $entry_id, $entry_url);
            do_action('kopor_purge_entry_cache', $entry_id, $entry_url);
        }
    }
}

// -----------------------------------------------------------------------------
// STATUS & ASSIGNMENT HANDLERS
// -----------------------------------------------------------------------------

add_action('wp_ajax_kopor_update_submission_status', 'kopor_update_submission_status_handler');

if (!function_exists('kopor_update_submission_status_handler')) {
    function kopor_update_submission_status_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');

        try {
            if (!function_exists('kopor_get_portal_roles')) {
                wp_send_json_error(esc_html__('System dependencies missing.', 'kosubmit-portal-lite'));
            }

            $roles = kopor_get_portal_roles();
            $current_user = wp_get_current_user();
            $user_roles = (array) $current_user->roles;

            $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
            $is_staff = in_array($roles['staff'], $user_roles);

            if (!$is_admin && !$is_staff) {
                wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
            }

            $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
            $new_status = isset($_POST['new_status']) ? sanitize_text_field(wp_unslash($_POST['new_status'])) : '';

            if (!$entry_id) {
                wp_send_json_error(esc_html__('Invalid entry.', 'kosubmit-portal-lite'));
            }

            global $wpdb;
            // Fetch form ID first so we can validate against the correct form's statuses
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $form_id = $wpdb->get_var($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $entry_id));

            if (!function_exists('kopor_get_submission_statuses')) {
                 wp_send_json_error(esc_html__('Status helper missing.', 'kosubmit-portal-lite'));
            }

            $valid_statuses = array_keys(kopor_get_submission_statuses($form_id));

            if (!in_array($new_status, $valid_statuses)) {
                wp_send_json_error(esc_html__('Invalid status.', 'kosubmit-portal-lite'));
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $form_id = $wpdb->get_var($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $entry_id));
            $kopor_status_meta_key = kopor_get_form_meta_key($form_id, 'kopor_submission_status_meta');

            global $wpdb;

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $old_status = $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s", $entry_id, $kopor_status_meta_key));
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $existing = $wpdb->get_var($wpdb->prepare("SELECT meta_id FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s", $entry_id, $kopor_status_meta_key));

            if ($existing) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $result = $wpdb->update("{$wpdb->prefix}frmt_form_entry_meta", ['meta_value' => $new_status], ['entry_id' => $entry_id, 'meta_key' => $kopor_status_meta_key], ['%s'], ['%d', '%s']);
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $result = $wpdb->insert("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $entry_id, 'meta_key' => $kopor_status_meta_key, 'meta_value' => $new_status], ['%d', '%s', '%s']);
            }

            if ($result !== false) {
                do_action('kopor_after_status_updated', $entry_id, $old_status, $new_status, get_current_user_id());
                kopor_purge_entry_cache($entry_id);

                $statuses = kopor_get_submission_statuses();
                wp_send_json_success([
                    'message' => esc_html__('Status updated.', 'kosubmit-portal-lite'),
                    'new_status_text' => esc_html($statuses[$new_status]),
                    'new_status_slug' => $new_status,
                    'entry_id' => $entry_id
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to update status.', 'kosubmit-portal-lite'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Server error.', 'kosubmit-portal-lite'));
        }
    }
}

add_action('wp_ajax_kopor_ajax_assign_staff', 'kopor_ajax_assign_staff_handler');

if (!function_exists('kopor_ajax_assign_staff_handler')) {
    function kopor_ajax_assign_staff_handler() {
        check_ajax_referer('kopor_ajax_assign', 'nonce'); 

        try {
            $roles = kopor_get_portal_roles();
            $current_user = wp_get_current_user();
            $user_roles = (array) $current_user->roles;
            
            $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
            $is_staff = in_array($roles['staff'], $user_roles);
            
            if (!$is_admin && !$is_staff) {
                wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
            }

            $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
            $staff_login = isset($_POST['staff_login']) ? sanitize_text_field(wp_unslash($_POST['staff_login'])) : '';

            if (!$entry_id) wp_send_json_error(esc_html__('Missing entry ID.', 'kosubmit-portal-lite'));
            if ($staff_login !== '' && !username_exists($staff_login)) wp_send_json_error(esc_html__('Invalid staff user.', 'kosubmit-portal-lite'));

            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $form_id = $wpdb->get_var($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $entry_id));
            $kopor_assigned_meta_key = kopor_get_form_meta_key($form_id, 'kopor_assigned_staff_meta');
            
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $old_staff = $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s", $entry_id, $kopor_assigned_meta_key));
            
            if ($staff_login === '') {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->delete("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $entry_id, 'meta_key' => $kopor_assigned_meta_key], ['%d', '%s']);
                $result = true;
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $existing = $wpdb->get_var($wpdb->prepare("SELECT meta_id FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key = %s", $entry_id, $kopor_assigned_meta_key));
                
                if ($existing) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $result = $wpdb->update("{$wpdb->prefix}frmt_form_entry_meta", ['meta_value' => $staff_login], ['entry_id' => $entry_id, 'meta_key' => $kopor_assigned_meta_key], ['%s'], ['%d', '%s']);
                } else {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $result = $wpdb->insert("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $entry_id, 'meta_key' => $kopor_assigned_meta_key, 'meta_value' => $staff_login], ['%d', '%s', '%s']);
                }
            }
            
            if ($result !== false) {
                do_action('kopor_after_entry_assigned', $entry_id, $old_staff, $staff_login);
                kopor_purge_entry_cache($entry_id);
                wp_send_json_success(['message' => esc_html__('Staff assignment updated.', 'kosubmit-portal-lite'), 'new_staff' => $staff_login, 'entry_id' => $entry_id]);
            } else {
                wp_send_json_error(esc_html__('Database error.', 'kosubmit-portal-lite'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Server error.', 'kosubmit-portal-lite'));
        }
    }
}

// -----------------------------------------------------------------------------
// CACHE-PROOF HTML GENERATION HANDLERS (DOM INJECTION)
// -----------------------------------------------------------------------------

add_action('wp_ajax_kopor_add_staff_note', 'kopor_add_staff_note_ajax_handler');

if (!function_exists('kopor_add_staff_note_ajax_handler')) {
    function kopor_add_staff_note_ajax_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        global $wpdb;
        
        $roles = kopor_get_portal_roles();
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        
        $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
        $is_staff = in_array($roles['staff'], $user_roles);
        if (!$is_admin && !$is_staff) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        
        $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
        $note_text = isset($_POST['note_text']) ? sanitize_textarea_field(wp_unslash($_POST['note_text'])) : '';
        
        if (!$entry_id || empty($note_text)) wp_send_json_error(esc_html__('Missing parameters.', 'kosubmit-portal-lite'));
        
        $result = kopor_add_staff_note($entry_id, $note_text, $current_user->ID);
        
        if ($result !== false) {
            do_action('kopor_after_staff_note_added', $entry_id, $note_text, $current_user->ID);
            kopor_purge_entry_cache($entry_id);
            
            $like_pattern = $wpdb->esc_like('kopor_staff_note_') . '%';
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $latest = $wpdb->get_row($wpdb->prepare(
                "SELECT meta_key FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key LIKE %s ORDER BY meta_id DESC LIMIT 1",
                $entry_id,
                $like_pattern
            ));
            
            $meta_key = $latest ? $latest->meta_key : 'kopor_staff_note_' . time();
            $author_name = $current_user->display_name ?: $current_user->user_login;
            
            ob_start();
            ?>
            <tr data-meta-key="<?php echo esc_attr($meta_key); ?>" style="display: none;">
                <td><?php echo wp_kses_post(nl2br(esc_html($note_text))); ?></td>
                <td><?php echo esc_html(current_time('M j, Y g:i a')); ?></td>
                <td><?php echo esc_html($author_name); ?></td>
                <td>
                    <button class="kopor-delete-staff-note kopor-btn kopor-btn-secondary kopor-btn-sm" 
                            data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                            data-meta-key="<?php echo esc_attr($meta_key); ?>"
                            title="<?php esc_attr_e('Delete this note', 'kosubmit-portal-lite'); ?>">
                        Delete
                    </button>
                </td>
            </tr>
            <?php
            $html = ob_get_clean();
            
            wp_send_json_success(['message' => esc_html__('Staff note added.', 'kosubmit-portal-lite'), 'html' => $html]);
        } else {
            wp_send_json_error(esc_html__('Failed to add note.', 'kosubmit-portal-lite'));
        }
    }
}

add_action('wp_ajax_kopor_add_doc_request', 'kopor_add_doc_request_ajax_handler');

if (!function_exists('kopor_add_doc_request_ajax_handler')) {
    function kopor_add_doc_request_ajax_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        global $wpdb;
        
        $roles = kopor_get_portal_roles();
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        
        $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
        $is_staff = in_array($roles['staff'], $user_roles);
        if (!$is_admin && !$is_staff) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        
        $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
        $request_text = isset($_POST['request_text']) ? sanitize_textarea_field(wp_unslash($_POST['request_text'])) : '';
        
        if (!$entry_id || empty($request_text)) wp_send_json_error(esc_html__('Missing parameters.', 'kosubmit-portal-lite'));
        
        $result = kopor_add_document_request($entry_id, $request_text, $current_user->ID);
        
        if ($result !== false) {
            do_action('kopor_after_document_request_saved', $entry_id, $request_text, $current_user->ID);
            kopor_purge_entry_cache($entry_id);
            
            $like_pattern = $wpdb->esc_like('kopor_doc_request_') . '%';
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $latest = $wpdb->get_row($wpdb->prepare(
                "SELECT meta_key FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d AND meta_key LIKE %s ORDER BY meta_id DESC LIMIT 1",
                $entry_id,
                $like_pattern
            ));
            
            $meta_key = $latest ? $latest->meta_key : 'kopor_doc_request_' . time();
            $author_name = $current_user->display_name ?: $current_user->user_login;
            
            ob_start();
            ?>
            <tr data-meta-key="<?php echo esc_attr($meta_key); ?>" style="display: none;">
                <td><?php echo wp_kses_post(nl2br(esc_html($request_text))); ?></td>
                <td><?php echo esc_html(current_time('M j, Y g:i a')); ?></td>
                <td><?php echo esc_html($author_name); ?></td>
                <td>
                    <button class="kopor-delete-doc-request kopor-btn kopor-btn-secondary kopor-btn-sm" 
                            data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                            data-meta-key="<?php echo esc_attr($meta_key); ?>"
                            title="<?php esc_attr_e('Delete this request', 'kosubmit-portal-lite'); ?>">
                        Delete
                    </button>
                </td>
            </tr>
            <?php
            $html = ob_get_clean();
            
            wp_send_json_success(['message' => esc_html__('Request sent.', 'kosubmit-portal-lite'), 'html' => $html]);
        } else {
            wp_send_json_error(esc_html__('Failed to send request.', 'kosubmit-portal-lite'));
        }
    }
}

// -----------------------------------------------------------------------------
// DELETION HANDLERS
// -----------------------------------------------------------------------------

add_action('wp_ajax_kopor_delete_staff_note', 'kopor_delete_staff_note_handler');
if (!function_exists('kopor_delete_staff_note_handler')) {
    function kopor_delete_staff_note_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        global $wpdb;
        
        $roles = kopor_get_portal_roles();
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        
        $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
        $is_staff = in_array($roles['staff'], $user_roles);
        if (!$is_admin && !$is_staff) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        
        $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
        $meta_key = isset($_POST['meta_key']) ? sanitize_text_field(wp_unslash($_POST['meta_key'])) : '';
        
        if (!$entry_id || !$meta_key || strpos($meta_key, 'kopor_staff_note_') !== 0) wp_send_json_error(esc_html__('Invalid data.', 'kosubmit-portal-lite'));
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $entry_id, 'meta_key' => $meta_key], ['%d', '%s']);
        
        if ($result !== false) {
            kopor_purge_entry_cache($entry_id);
            do_action('kopor_after_staff_note_deleted', $entry_id, $meta_key, $current_user->ID);
            wp_send_json_success(['message' => esc_html__('Note deleted.', 'kosubmit-portal-lite')]);
        } else {
            wp_send_json_error(esc_html__('Failed to delete.', 'kosubmit-portal-lite'));
        }
    }
}

add_action('wp_ajax_kopor_delete_doc_request', 'kopor_delete_doc_request_handler');
if (!function_exists('kopor_delete_doc_request_handler')) {
    function kopor_delete_doc_request_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        global $wpdb;
        
        $roles = kopor_get_portal_roles();
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        
        $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
        $is_staff = in_array($roles['staff'], $user_roles);
        if (!$is_admin && !$is_staff) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        
        $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
        $meta_key = isset($_POST['meta_key']) ? sanitize_text_field(wp_unslash($_POST['meta_key'])) : '';
        
        if (!$entry_id || !$meta_key || strpos($meta_key, 'kopor_doc_request_') !== 0) wp_send_json_error(esc_html__('Invalid data.', 'kosubmit-portal-lite'));
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->delete("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $entry_id, 'meta_key' => $meta_key], ['%d', '%s']);
        
        if ($result !== false) {
            kopor_purge_entry_cache($entry_id);
            do_action('kopor_after_doc_request_deleted', $entry_id, $meta_key, $current_user->ID);
            wp_send_json_success(['message' => esc_html__('Request deleted.', 'kosubmit-portal-lite')]);
        } else {
            wp_send_json_error(esc_html__('Failed to delete.', 'kosubmit-portal-lite'));
        }
    }
}

add_action('wp_ajax_kopor_delete_uploaded_document', 'kopor_delete_uploaded_document_handler');
if (!function_exists('kopor_delete_uploaded_document_handler')) {
    function kopor_delete_uploaded_document_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        global $wpdb;
        
        $roles = kopor_get_portal_roles();
        $current_user = wp_get_current_user();
        $user_roles = (array) $current_user->roles;
        
        $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
        $is_staff = in_array($roles['staff'], $user_roles);
        if (!$is_admin && !$is_staff) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        
        $entry_id = isset($_POST['entry_id']) ? intval(wp_unslash($_POST['entry_id'])) : 0;
        $document_entry_id = isset($_POST['document_entry_id']) ? intval(wp_unslash($_POST['document_entry_id'])) : 0;
        
        if (!$entry_id || !$document_entry_id) wp_send_json_error(esc_html__('Invalid data.', 'kosubmit-portal-lite'));
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $doc_info = $wpdb->get_row($wpdb->prepare("SELECT form_id FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d", $document_entry_id));
        if (!$doc_info) wp_send_json_error(esc_html__('Document not found.', 'kosubmit-portal-lite'));
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->delete("{$wpdb->prefix}frmt_form_entry", ['entry_id' => $document_entry_id], ['%d']);
        if ($deleted !== false) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->delete("{$wpdb->prefix}frmt_form_entry_meta", ['entry_id' => $document_entry_id], ['%d']);
            do_action('kopor_after_document_deleted', $entry_id, $document_entry_id, $current_user->ID);
            kopor_purge_entry_cache($entry_id);
            wp_send_json_success(['message' => esc_html__('Document deleted.', 'kosubmit-portal-lite')]);
        } else {
            wp_send_json_error(esc_html__('Failed to delete.', 'kosubmit-portal-lite'));
        }
    }
}

// -----------------------------------------------------------------------------
// MISC HANDLERS
// -----------------------------------------------------------------------------

add_action('wp_ajax_kopor_load_tab', 'kopor_ajax_load_tab_handler');
if (!function_exists('kopor_ajax_load_tab_handler')) {
    function kopor_ajax_load_tab_handler() {
        check_ajax_referer('kopor_ajax_assign', 'nonce');
        if (!current_user_can('read')) wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));

        $tab = isset($_POST['tab']) ? sanitize_text_field(wp_unslash($_POST['tab'])) : '';
        $allowed_tabs = ['admin', 'staff', 'client', 'settings']; 
        if (!in_array($tab, $allowed_tabs)) wp_send_json_error(esc_html__('Invalid tab.', 'kosubmit-portal-lite'));
        
        if (in_array($tab, ['admin', 'staff', 'client'])) {
            $file = KOPOR_PATH . 'includes/dashboards/' . $tab . '.php';
            if (file_exists($file)) {
                require_once $file; 
                $function_name = 'kopor_' . $tab . '_dashboard_view';
                if (function_exists($function_name)) {
                    ob_start();
                    echo wp_kses_post( $function_name() );
                    wp_send_json_success(['html' => ob_get_clean()]); 
                }
            }
        }
        wp_send_json_error(esc_html__('Could not load tab.', 'kosubmit-portal-lite'));
    }
}

// -----------------------------------------------------------------------------
// DOCUMENT UPLOAD LINKING UTILITIES
// -----------------------------------------------------------------------------

if (!function_exists('kopor_get_uploaded_attachment_ids')) {
    function kopor_get_uploaded_attachment_ids( $field_data ) {
        $attachment_ids = [];
        $upload_field_slug_default = 'upload-1'; 

        foreach ($field_data as $field) {
            if (isset($field['name']) && strpos($field['name'], 'upload-') !== false && is_array($field['value']) && isset($field['value']['file_id'])) $attachment_ids[] = (int) $field['value']['file_id'];
            if (isset($field['name']) && strpos($field['name'], 'upload-') !== false && is_numeric($field['value'])) $attachment_ids[] = (int) $field['value'];
        }
        foreach ($field_data as $key => $value) {
            if (strpos($key, $upload_field_slug_default) !== false && is_array($value) && isset($value['file_id'])) $attachment_ids[] = (int) $value['file_id'];
        }
        return array_filter(array_unique($attachment_ids));
    }
}

if (!function_exists('kopor_link_document_to_entry')) {
    function kopor_link_document_to_entry( $original_entry_id, $field_data, $document_type ) {
        if ( ! class_exists( 'Forminator_API' ) || ! $original_entry_id || empty( $field_data ) ) return;
        $attachment_ids = kopor_get_uploaded_attachment_ids( $field_data );
        if ( empty( $attachment_ids ) ) return; 

        foreach ( $attachment_ids as $attachment_id ) {
            $file_title = get_the_title( $attachment_id );
            
            /* translators: 1: File Title, 2: Entry ID, 3: Document Type */
            $post_title = sprintf( esc_html__('%1$s for Entry #%2$d (%3$s)', 'kosubmit-portal-lite'), $file_title, $original_entry_id, $document_type );
            
            $new_post_id = wp_insert_post( [
                'post_title' => $post_title,
                'post_status' => 'publish', 'post_type' => 'kopor_document', 'post_author' => get_current_user_id(),
            ] );

            if ( ! is_wp_error( $new_post_id ) ) {
                update_post_meta( $new_post_id, 'kopor_entry_id_link', $original_entry_id );
                update_post_meta( $new_post_id, 'kopor_document_attachment_id', $attachment_id );
                update_post_meta( $new_post_id, 'kopor_document_type', $document_type );
                $document_list = Forminator_API::get_entry_meta( $original_entry_id, 'kopor_linked_documents', true );
                if ( ! is_array( $document_list ) ) $document_list = [];
                $document_list[] = $new_post_id;
                Forminator_API::update_entry_meta( $original_entry_id, 'kopor_linked_documents', $document_list );
            }
        }
    }
}

add_action('forminator_custom_form_submit_success', 'kopor_handle_client_doc_upload_status', 10, 3);
if (!function_exists('kopor_handle_client_doc_upload_status')) {
    function kopor_handle_client_doc_upload_status($form_id, $response, $data) {
        if (intval($form_id) !== intval(get_option('kopor_upload_client_docs_form_id'))) return; 
        $original_entry_id = $data['submission_id'] ?? null; 
        if (empty($original_entry_id)) return;

        kopor_purge_entry_cache(intval($original_entry_id));
        kopor_link_document_to_entry(intval($original_entry_id), $data, 'client_requested_docs');
    }
}

add_action('forminator_custom_form_submit_success', 'kopor_handle_staff_doc_upload_status', 10, 3);
if (!function_exists('kopor_handle_staff_doc_upload_status')) {
    function kopor_handle_staff_doc_upload_status($form_id, $response, $data) {
        $review_id = (int) get_option('kopor_upload_client_review_form_id');
        $final_id = (int) get_option('kopor_upload_final_form_id');
        
        if ( $form_id === $review_id || $form_id === $final_id ) {
            $original_entry_id = $data['submission_id'] ?? null; 
            if (empty($original_entry_id)) return;

            $entry_id = intval($original_entry_id);
            $doc_type = ($form_id === $review_id) ? 'staff_review_upload' : 'staff_final_upload';

            kopor_purge_entry_cache($entry_id);
            kopor_link_document_to_entry($entry_id, $data, $doc_type);
        }
    }
}

// -----------------------------------------------------------------------------
// NEW ENTRIES CHECKER
// -----------------------------------------------------------------------------

add_action('wp_ajax_kopor_check_new_entries', 'kopor_check_new_entries_handler');
if (!function_exists('kopor_check_new_entries_handler')) {
    function kopor_check_new_entries_handler() {
        check_ajax_referer('kopor_v5_nonce_action', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error();
        
        $last_check = isset($_POST['last_check']) ? intval(wp_unslash($_POST['last_check'])) : 0;
        if (!$last_check) wp_send_json_error();
        
        global $wpdb;
        $current_user = wp_get_current_user();
        $roles = kopor_get_portal_roles();
        
        $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
        $check_datetime = gmdate('Y-m-d H:i:s', $last_check);
        $user_roles = (array) $current_user->roles;
        
        $has_new = false;
        
        if (current_user_can('manage_options') || in_array($roles['admin'], $user_roles)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT e.entry_id) FROM {$wpdb->prefix}frmt_form_entry e LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != '' WHERE e.date_created > %s AND m_secondary.entry_id IS NULL", $kopor_submission_id_meta_key, $check_datetime));
            $has_new = ($count > 0);
        } elseif (in_array($roles['staff'], $user_roles)) {
            $staff_login = $current_user->user_login;
            $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT e.entry_id) FROM {$wpdb->prefix}frmt_form_entry e INNER JOIN {$wpdb->prefix}frmt_form_entry_meta m_staff ON e.entry_id = m_staff.entry_id AND m_staff.meta_key = %s AND m_staff.meta_value = %s LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != '' WHERE e.date_created > %s AND m_secondary.entry_id IS NULL", $kopor_assigned_meta_key, $staff_login, $kopor_submission_id_meta_key, $check_datetime));
            $has_new = ($count > 0);
        } elseif (in_array($roles['client'], $user_roles)) {
            $kopor_user_id_meta_key = get_option('kopor_user_id_meta', 'hidden-1');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT e.entry_id) FROM {$wpdb->prefix}frmt_form_entry e INNER JOIN {$wpdb->prefix}frmt_form_entry_meta m_user ON e.entry_id = m_user.entry_id AND m_user.meta_key = %s AND m_user.meta_value = %s LEFT JOIN {$wpdb->prefix}frmt_form_entry_meta m_secondary ON e.entry_id = m_secondary.entry_id AND m_secondary.meta_key = %s AND m_secondary.meta_value != '' WHERE e.date_created > %s AND m_secondary.entry_id IS NULL", $kopor_user_id_meta_key, $current_user->ID, $kopor_submission_id_meta_key, $check_datetime));
            $has_new = ($count > 0);
        }
        
        wp_send_json_success(['has_new_entries' => $has_new, 'timestamp' => time()]);
    }
}