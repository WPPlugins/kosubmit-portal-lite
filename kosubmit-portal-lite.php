<?php
/**
 * Plugin Name:       kosubmit portal lite
 * Description:       Role-aware client portal with form entry dashboards, workflow tracking, and staff assignment.
 * Version:           12.2.1
 * Author:            kreativekabbage
 * Requires at least: 6.8
 * Tested up to:      7.0.2
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kosubmit-portal-lite
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || die;

if ( ! defined( 'KOPOR_VERSION' ) ) {
    define('KOPOR_VERSION', '12.1.11'); 
}

// Define constants
if ( ! defined( 'KOPOR_PATH' ) ) {
    define('KOPOR_PATH', plugin_dir_path(__FILE__));
}
if ( ! defined( 'KOPOR_URL' ) ) {
    define('KOPOR_URL', plugin_dir_url(__FILE__));
}

// Activation & Dependency Handler
require_once KOPOR_PATH . 'includes/activation-handler.php';

// Security Helpers (CRITICAL: Must load early)
require_once KOPOR_PATH . 'includes/security-helpers.php';

// Core Components
require_once KOPOR_PATH . 'includes/shortcode.php';
require_once KOPOR_PATH . 'includes/ajax-handlers.php';
require_once KOPOR_PATH . 'includes/settings-handler.php';
require_once KOPOR_PATH . 'includes/core-settings.php'; 

// Integrations Base
require_once KOPOR_PATH . 'includes/integrations-page.php'; 

// Dashboard Views 
require_once KOPOR_PATH . 'includes/dashboard-wrapper.php';

// Submission Tracking & Document Management
require_once KOPOR_PATH . 'includes/submission-tracker.php';

// Notification System
require_once KOPOR_PATH . 'includes/notifications/notification-handler.php';
require_once KOPOR_PATH . 'includes/notifications/notification-templates.php';
require_once KOPOR_PATH . 'includes/notifications/notification-triggers.php';
require_once KOPOR_PATH . 'includes/notifications/notification-settings.php';

// Frontend Settings Management
require_once KOPOR_PATH . 'includes/frontend-settings-ajax.php';

// Entry Detail Page Handler
require_once KOPOR_PATH . 'includes/entry-detail-page.php';

// Forminator Specific Enhancements (Lite Base)
require_once KOPOR_PATH . 'includes/integrations/forminator/form-access-control.php';

// Quick Guide and Upsell Pages
require_once KOPOR_PATH . 'includes/upsell-handler.php';

// HELPER: Check if a shortcode is present on the current post
function kopor_has_portal_shortcode() {
    global $post;
    if ( ! is_a( $post, 'WP_Post' ) ) {
        return false;
    }
    return has_shortcode( $post->post_content, 'kopor_portal' );
}

/**
 * Enqueue front-end assets (CSS and JavaScript)
 */
function kopor_enqueue_assets() {
    $plugin_version = KOPOR_VERSION; 
    
    $load_scripts = kopor_has_portal_shortcode();
    
    if ($load_scripts) {
        wp_enqueue_style('kopor-variables', KOPOR_URL . 'assets/kopor-variables.css', [], $plugin_version);
        wp_enqueue_style('kopor-style', KOPOR_URL . 'assets/kopor-style.css', ['kopor-variables'], $plugin_version);
        wp_enqueue_style('kopor-dashboard-styles', KOPOR_URL . 'assets/dashboard-styles.css', ['kopor-style'], $plugin_version);

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['entry_id'])) {
            wp_enqueue_style('kopor-detail-view', KOPOR_URL . 'assets/detail-view.css', ['kopor-style', 'kopor-dashboard-styles'], $plugin_version);
        }
        
        wp_register_style('kopor-print-style', KOPOR_URL . 'assets/kopor-print.css', ['kopor-variables'], $plugin_version);
        
        wp_enqueue_script('kopor-admin-script', KOPOR_URL . 'assets/kopor-admin.js', ['jquery'], $plugin_version, true);
        
        wp_localize_script('kopor-admin-script', 'kopor_ajax', [
            'nonce'    => wp_create_nonce('kopor_ajax_assign'),
            'v5_nonce' => wp_create_nonce('kopor_v5_nonce_action'),
            'ajaxurl'  => admin_url('admin-ajax.php'),
            'debug'    => (defined('WP_DEBUG') && WP_DEBUG) ? true : false
        ]);
    }
}
add_action('wp_enqueue_scripts', 'kopor_enqueue_assets', 15);

// Enqueue assets for DASHBOARDS
add_action('admin_enqueue_scripts', function($hook) {
    if (strpos($hook, 'kosubmit-portal-lite') !== false || strpos($hook, 'kopor-') !== false) {
        
        wp_enqueue_style('kopor-admin-style', KOPOR_URL . 'assets/kopor-style.css', [], KOPOR_VERSION);
        wp_enqueue_style('kopor-dashboard-styles', KOPOR_URL . 'assets/dashboard-styles.css', ['kopor-admin-style'], KOPOR_VERSION);
        wp_enqueue_script('kopor-admin-settings', KOPOR_URL . 'assets/kopor-admin.js', ['jquery'], KOPOR_VERSION, true);
        
        wp_localize_script('kopor-admin-settings', 'kopor_ajax', [
            'nonce'    => wp_create_nonce('kopor_ajax_assign'),
            'v5_nonce' => wp_create_nonce('kopor_v5_nonce_action'),
            'ajaxurl'  => admin_url('admin-ajax.php')
        ]);
    }
});

/**
 * Add "Get Pro" link to the plugin action links
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'kopor_add_pro_action_link');
function kopor_add_pro_action_link($links) {
    // Fetch the URL from your upsell class, with a safe fallback
    $url = class_exists('kopor_upsell') ? kopor_upsell::PRO_PURCHASE_URL : 'https://kreativekabbage.com';
    
    // Updated with the correct text domain: kosubmit-portal-lite
    $pro_link = '<a href="' . esc_url($url) . '" target="_blank" style="color: #c7ae6a; font-weight: bold;">' . esc_html__('Get Pro', 'kosubmit-portal-lite') . '</a>';
    
    array_push($links, $pro_link);
    return $links;
}