<?php
/**
 * kosubmit portal lite - Security Helper Library
 * Version: 12.1.7 (Compliant)
 * Centralized security functions for consistent protection across the plugin
 */

// Exit if accessed directly
defined('ABSPATH') || die;

/**
 * Verify AJAX request with nonce and capability check
 */
function kopor_verify_ajax_request($nonce_action, $capability = 'read', $send_json = true) {
    if (!check_ajax_referer($nonce_action, 'nonce', false)) {
        if ($send_json) {
            wp_send_json_error(esc_html__('Security verification failed. Please refresh and try again.', 'kosubmit-portal-lite'));
        }
        return false;
    }
    
    if (!current_user_can($capability)) {
        if ($send_json) {
            wp_send_json_error(esc_html__('Permission denied. You do not have access to this action.', 'kosubmit-portal-lite'));
        }
        return false;
    }
    
    return true;
}

/**
 * Verify AJAX request with portal role check
 */
function kopor_verify_ajax_portal_request($nonce_action, $allowed_roles, $send_json = true) {
    if (!check_ajax_referer($nonce_action, 'nonce', false)) {
        if ($send_json) {
            wp_send_json_error(esc_html__('Security verification failed. Please refresh and try again.', 'kosubmit-portal-lite'));
        }
        return false;
    }
    
    $portal_roles = kopor_get_portal_roles();
    $current_user = wp_get_current_user();
    $user_roles = (array) $current_user->roles;
    
    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    $has_permission = current_user_can('manage_options'); 
    
    foreach ($allowed_roles as $role) {
        if (isset($portal_roles[$role]) && in_array($portal_roles[$role], $user_roles)) {
            $has_permission = true;
            break;
        }
    }
    
    if (!$has_permission) {
        if ($send_json) {
            $roles_list = implode(', ', array_map('esc_html', $allowed_roles));
			/* translators: %s: Comma-separated list of required roles */
            wp_send_json_error( sprintf(esc_html__('Permission denied. You must be: %s', 'kosubmit-portal-lite'), $roles_list));
        }
        return false;
    }
    
    return true;
}

/**
 * Sanitize a specific value based on type
 */
function kopor_sanitize_value($value, $type = 'text') {
    switch ($type) {
        case 'email':
            return sanitize_email($value);
            
        case 'int':
            return intval($value);
            
        case 'float':
            return floatval($value);
            
        case 'bool':
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            
        case 'array':
            return is_array($value) ? kopor_sanitize_array_recursive($value) : [];
            
        case 'url':
            return esc_url_raw($value);
            
        case 'textarea':
            return sanitize_textarea_field($value);
            
        case 'html':
            return wp_kses_post($value);
            
        case 'key':
            return sanitize_key($value);

        case 'text':
        default:
            return sanitize_text_field($value);
    }
}

/**
 * Helper to recursively sanitize arrays
 */
function kopor_sanitize_array_recursive($array) {
    $sanitized = [];
    foreach ($array as $key => $value) {
        $key = sanitize_text_field($key);
        if (is_array($value)) {
            $sanitized[$key] = kopor_sanitize_array_recursive($value);
        } else {
            $sanitized[$key] = sanitize_text_field($value);
        }
    }
    return $sanitized;
}

/**
 * Validate entry ID and ownership
 */
function kopor_validate_entry_access($entry_id, $check_ownership = false) {
    if (!$entry_id || $entry_id < 1) {
        return false;
    }
    
    if (!class_exists('Forminator_API')) {
        return false;
    }
    
    $main_form_id = get_option('kopor_main_form_id');
    if (!$main_form_id) {
        return false;
    }
    
    try {
        $entry = Forminator_API::get_entry($main_form_id, $entry_id);
        
        if (!$entry) {
            return false;
        }
        
        if ($check_ownership) {
            $current_user = wp_get_current_user();
            
            $portal_roles = kopor_get_portal_roles();
            $user_roles = (array) $current_user->roles;
            
            if (current_user_can('manage_options') || 
                in_array($portal_roles['admin'], $user_roles) ||
                in_array($portal_roles['staff'], $user_roles)) {
                return true;
            }
            
            $user_id_field = get_option('kopor_user_id_meta', 'hidden-1'); 
            
            $entry_user_id = isset($entry->meta_data[$user_id_field]['value']) 
                ? intval($entry->meta_data[$user_id_field]['value']) 
                : 0;
            
            if ($entry_user_id !== $current_user->ID) {
                return false;
            }
        }
        
        return true;
        
    } catch (Exception $e) {
        kopor_log_error('Entry validation failed', [
            'entry_id' => $entry_id,
            'error' => $e->getMessage()
        ]);
        return false;
    }
}

/**
 * Log error with context
 */
function kopor_log_error($message, $context = [], $level = 'error') {
    if (!defined('WP_DEBUG') || !WP_DEBUG) {
        return;
    }
    
    $log_message = sprintf(
        '[Kopor Lite %s] %s',
        strtoupper($level),
        $message
    );
    
    if (!empty($context)) {
        $log_message .= ' | Context: ' . wp_json_encode($context);
    }
    
    $current_user = wp_get_current_user();
    if ($current_user->ID) {
        $log_message .= sprintf(
            ' | User: %s (ID: %d)',
            $current_user->user_login,
            $current_user->ID
        );
    }
    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
    error_log($log_message);
}

/**
 * Log security event
 */
function kopor_log_security_event($event, $details = []) {
    $details['ip'] = kopor_get_client_ip();
    $details['user_agent'] = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : 'unknown';
    
    kopor_log_error('SECURITY: ' . $event, $details, 'warning');
}

/**
 * Safely update entry meta
 */
function kopor_update_entry_meta_safe($entry_id, $meta_key, $value) {
    global $wpdb;
    
    $entry_id = intval($entry_id);
    $meta_key = sanitize_key($meta_key);
    
    if ($entry_id < 1 || empty($meta_key)) {
        kopor_log_error('Invalid entry meta update', [
            'entry_id' => $entry_id,
            'meta_key' => $meta_key
        ]);
        return false;
    }
    
    try {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT meta_id FROM {$wpdb->prefix}frmt_form_entry_meta 
             WHERE entry_id = %d AND meta_key = %s",
            $entry_id,
            $meta_key
        ));
        
        if ($exists) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $result = $wpdb->update(
                "{$wpdb->prefix}frmt_form_entry_meta",
                ['meta_value' => $value],
                ['entry_id' => $entry_id, 'meta_key' => $meta_key],
                ['%s'],
                ['%d', '%s']
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $result = $wpdb->insert(
                "{$wpdb->prefix}frmt_form_entry_meta",
                [
                    'entry_id' => $entry_id,
                    'meta_key' => $meta_key,
                    'meta_value' => $value
                ],
                ['%d', '%s', '%s']
            );
        }
        
        if ($result === false) {
            kopor_log_error('Entry meta update failed', [
                'entry_id' => $entry_id,
                'meta_key' => $meta_key,
                'wpdb_error' => $wpdb->last_error
            ]);
            return false;
        }
        
        return true;
        
    } catch (Exception $e) {
        kopor_log_error('Entry meta update exception', [
            'entry_id' => $entry_id,
            'meta_key' => $meta_key,
            'error' => $e->getMessage()
        ]);
        return false;
    }
}

/**
 * Safely get entry meta
 */
function kopor_get_entry_meta_safe($entry_id, $meta_key, $default = '') {
    global $wpdb;
    
    $entry_id = intval($entry_id);
    $meta_key = sanitize_key($meta_key);
    
    if ($entry_id < 1 || empty($meta_key)) {
        return $default;
    }
    
    try {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
             WHERE entry_id = %d AND meta_key = %s",
            $entry_id,
            $meta_key
        ));
        
        return $value !== null ? $value : $default;
        
    } catch (Exception $e) {
        kopor_log_error('Entry meta retrieval exception', [
            'entry_id' => $entry_id,
            'meta_key' => $meta_key,
            'error' => $e->getMessage()
        ]);
        return $default;
    }
}

/**
 * Check if action is rate limited
 */
function kopor_is_rate_limited($action, $user_id = 0, $limit = 10, $timeframe = 60) {
    $identifier = $user_id ? 'user_' . $user_id : kopor_get_client_ip();
    $transient_key = 'kopor_rate_limit_' . md5($action . $identifier);
    
    $attempts = get_transient($transient_key);
    
    if ($attempts === false) {
        set_transient($transient_key, 1, $timeframe);
        return false;
    }
    
    if ($attempts >= $limit) {
        kopor_log_security_event('Rate limit exceeded', [
            'action' => $action,
            'user_id' => $user_id,
            'attempts' => $attempts,
            'limit' => $limit
        ]);
        return true;
    }
    
    set_transient($transient_key, $attempts + 1, $timeframe);
    return false;
}

/**
 * Validate uploaded file
 */
function kopor_validate_upload($file, $allowed_types = [], $max_size = 5242880) {
    if (empty($allowed_types)) {
        $allowed_types = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
    }
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return new WP_Error('invalid_file', esc_html__('Invalid file upload.', 'kosubmit-portal-lite'));
    }
    
    $error_code = intval($file['error']);
    
    if ($error_code !== UPLOAD_ERR_OK) {
		/* translators: %s: Error Code */
        return new WP_Error('upload_error', sprintf( esc_html__('File upload failed with error code: %d', 'kosubmit-portal-lite'), $error_code));
    }
    
    if (intval($file['size']) > $max_size) {
        return new WP_Error('file_too_large', sprintf(
			/* translators: %s: Max File Size */
            esc_html__('File is too large. Maximum size: %s', 'kosubmit-portal-lite'),
            size_format($max_size)
        ));
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed_types)) {
        return new WP_Error('invalid_file_type', sprintf(
			/* translators: %s: File Type */
            esc_html__('File type not allowed: %s', 'kosubmit-portal-lite'),
            esc_html($mime)
        ));
    }
    
    $filename = sanitize_file_name($file['name']);
    
    return [
        'name' => $filename,
        'type' => $mime,
        'tmp_name' => $file['tmp_name'],
        'size' => $file['size']
    ];
}

/**
 * Check if request is from valid referrer
 */
function kopor_is_valid_referrer() {
    $referer = wp_get_referer();
    $site_url = site_url();
    
    return $referer && strpos($referer, $site_url) === 0;
}

/**
 * Get sanitized IP address
 */
function kopor_get_client_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwarded = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
        $ips = explode(',', $forwarded);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}