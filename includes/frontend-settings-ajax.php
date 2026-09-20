<?php
/**
 * kosubmit portal lite - Frontend Settings AJAX Handlers
 * Version: 13.1.0 (Compliant)
 * Handles all settings management from the frontend portal (admin dashboard view)
 */

// Exit if accessed directly
defined('ABSPATH') || die;

// ============================================
// STAFF USER MANAGEMENT
// ============================================

// Delete Staff User
add_action('wp_ajax_kopor_delete_staff', 'kopor_ajax_delete_staff');

function kopor_ajax_delete_staff() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'kopor_staff_action')) {
        wp_send_json_error(esc_html__('Security check failed. Please refresh the page and try again.', 'kosubmit-portal-lite'));
        wp_die();
    }
    
    $roles = kopor_get_portal_roles();
    $current_user = wp_get_current_user();
    $user_roles = (array) $current_user->roles;
    
    $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
    
    if (!$is_admin) {
        wp_send_json_error(esc_html__('Permission denied.', 'kosubmit-portal-lite'));
        wp_die();
    }
    
    $user_id = isset($_POST['user_id']) ? intval(wp_unslash($_POST['user_id'])) : 0;
    
    if (!$user_id) {
        wp_send_json_error(esc_html__('Invalid user ID', 'kosubmit-portal-lite'));
        wp_die();
    }
    
    if ($user_id === get_current_user_id()) {
        wp_send_json_error(esc_html__('You cannot delete your own account', 'kosubmit-portal-lite'));
        wp_die();
    }
    
    $user = get_userdata($user_id);
    if (!$user) {
        wp_send_json_error(esc_html__('User not found', 'kosubmit-portal-lite'));
        wp_die();
    }
    
    global $wpdb;
    $kopor_assigned_meta_key = get_option('kopor_assigned_staff_meta', 'assigned_staff');
    
    // Unassign user from all entries before deleting
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->delete(
        "{$wpdb->prefix}frmt_form_entry_meta",
        [
            'meta_key' => $kopor_assigned_meta_key,
            'meta_value' => $user->user_login
        ]
    );
    
    if ( ! function_exists( 'wp_delete_user' ) ) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
    }
    
    if (function_exists('wp_delete_user')) {
        $deleted = wp_delete_user($user_id);
        
        if ($deleted) {
            wp_send_json_success([
                'message' => esc_html__('Staff user deleted successfully', 'kosubmit-portal-lite'),
                'user_id' => $user_id
            ]);
        } else {
            wp_send_json_error(esc_html__('Failed to delete user', 'kosubmit-portal-lite'));
        }
    } else {
        wp_send_json_error(esc_html__('User deletion function not available.', 'kosubmit-portal-lite'));
    }
}