<?php
/**
 * kosubmit portal lite - Shortcode Handler
 * Version: 12.1.7 (Compliant)
 * Core router for the [kopor_portal] shortcode.
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || die; 

add_shortcode('kopor_portal', 'kopor_portal_shortcode');

function kopor_portal_shortcode() {
    if (!function_exists('kopor_load_dashboard_wrapper')) {
        return '<p>' . esc_html__('Error: Dashboard components not fully loaded.', 'kosubmit-portal-lite') . '</p>';
    }

    $output = '';
    
    // COMPLIANCE: Use wp_unslash before intval/sanitization
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $entry_id = isset($_GET['entry_id']) ? intval(wp_unslash($_GET['entry_id'])) : 0;

    if ( $entry_id > 0 ) {
        
        if (!is_user_logged_in()) {
            return '<p class="kopor-error">' . esc_html__('Please log in to view portal details.', 'kosubmit-portal-lite') . '</p>';
        }

        // COMPLIANCE: Use wp_unslash before sanitization
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['kopor_entry_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['kopor_entry_nonce'])), 'kopor_view_entry_' . $entry_id)) {
            return '<p class="kopor-error">' . esc_html__('Security check failed. The link may have expired, or you do not have permission to view it.', 'kosubmit-portal-lite') . '</p>';
        }

        if (function_exists('kopor_render_entry_detail_page')) {
            $output = kopor_render_entry_detail_page($entry_id);
        } else {
            $output = '<p>' . esc_html__('Error: Entry detail page handler not loaded.', 'kosubmit-portal-lite') . '</p>';
        }
    } else {
        $output = kopor_load_dashboard_wrapper();
    }

    // Strip wrapping <p> tags if present to prevent layout breaking
    if ( substr( $output, 0, 3 ) === '<p>' && substr( $output, -4 ) === '</p>' ) {
         $output = substr( $output, 3, -4 );
    }

    return $output;
}