<?php
/**
 * kosubmit portal lite - Notification Templates
 * Email templates for all notification types
 * Version: 13.2.0 (Compliant)
 */

// Exit if accessed directly
defined('ABSPATH') || die;

function kopor_get_email_color() {
    // Allows Pro to inject the custom white-label color
    return apply_filters('kopor_email_primary_color', '#2b2b2a');
}

function kopor_get_notification_subject($type, $data = []) {
    $site_name = get_bloginfo('name');
    $entry_id = isset($data['entry_id']) ? $data['entry_id'] : '';
    
    /* translators: 1: Site name, 2: Entry ID */
    $doc_req = sprintf(esc_html__('[%1$s] Documents Requested - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $fin_doc = sprintf(esc_html__('[%1$s] Your Documents are Ready - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $cli_doc = sprintf(esc_html__('[%1$s] Client Uploaded Documents - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $sta_upd = sprintf(esc_html__('[%1$s] Status Update - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $ent_ass = sprintf(esc_html__('[%1$s] New Entry Assigned to You - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $sta_not = sprintf(esc_html__('[%1$s] New Note Added - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $sub_rec = sprintf(esc_html__('[%1$s] Submission Received - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: %s: Site name */
    $sta_cre = sprintf(esc_html__('[%s] Welcome! Your Account Has Been Created', 'kosubmit-portal-lite'), $site_name);
    /* translators: 1: Site name, 2: Entry ID */
    $sta_rea = sprintf(esc_html__('[%1$s] Entry Unassigned - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $doc_del = sprintf(esc_html__('[%1$s] Document Request Canceled - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $fil_del = sprintf(esc_html__('[%1$s] Document Removed - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);
    /* translators: 1: Site name, 2: Entry ID */
    $not_del = sprintf(esc_html__('[%1$s] Staff Note Deleted - Entry #%2$s', 'kosubmit-portal-lite'), $site_name, $entry_id);

    $subjects = [
        'document_requested' => $doc_req,
        'final_document_uploaded' => $fin_doc,
        'client_document_uploaded' => $cli_doc,
        'status_updated' => $sta_upd,
        'entry_assigned' => $ent_ass,
        'staff_note_added' => $sta_not,
        'submission_received' => $sub_rec,
        'staff_created' => $sta_cre,
        'staff_reassigned' => $sta_rea,
        'doc_request_deleted' => $doc_del,
        'document_deleted' => $fil_del,
        'staff_note_deleted' => $not_del
    ];
    
    /* translators: %s: Site name */
    return isset($subjects[$type]) ? $subjects[$type] : sprintf(esc_html__('[%s] Portal Notification', 'kosubmit-portal-lite'), $site_name);
}

function kopor_get_notification_template($type, $vars = []) {
    
    // Check if Pro has a custom template to use instead
    $custom_template = apply_filters('kopor_custom_email_template', false, $type, $vars);
    if ( $custom_template ) {
        return $custom_template;
    }

    $template = '';
    
    switch ($type) {
        case 'document_requested':
            $template = kopor_template_document_requested($vars);
            break;
        case 'final_document_uploaded':
            $template = kopor_template_final_document_uploaded($vars);
            break;
        case 'client_document_uploaded':
            $template = kopor_template_client_document_uploaded($vars);
            break;
        case 'status_updated':
            $template = kopor_template_status_updated($vars);
            break;
        case 'entry_assigned':
            $template = kopor_template_entry_assigned($vars);
            break;
        case 'staff_note_added':
            $template = kopor_template_staff_note_added($vars);
            break;
        case 'submission_received':
            $template = kopor_template_submission_received($vars);
            break;
        case 'staff_created':
            $template = kopor_template_staff_created($vars);
            break;
        case 'staff_reassigned':
            $template = kopor_template_staff_reassigned($vars);
            break;
        case 'doc_request_deleted':
            $template = kopor_template_doc_request_deleted($vars);
            break;
        case 'document_deleted':
            $template = kopor_template_document_deleted($vars);
            break;
        case 'staff_note_deleted':
            $template = kopor_template_staff_note_deleted($vars);
            break;
        default:
            $template = kopor_template_generic($vars);
            break;
    }
    
    return kopor_wrap_email_template($template);
}

function kopor_wrap_email_template($content) {
    $site_name = get_bloginfo('name');
    $site_url = get_site_url();
    $primary_color = kopor_get_email_color();
    
    /* translators: %s: Site name */
    $footer_msg = sprintf(esc_html__('This is an automated message from %s', 'kosubmit-portal-lite'), esc_html($site_name));
    
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>' . esc_html($site_name) . ' Notification</title>
        <style>
            /* Dark Mode Styles */
            @media (prefers-color-scheme: dark) {
                body, .wrapper-bg { background-color: #121212 !important; }
                .card-bg { background-color: #1e1e1e !important; }
                .footer-bg { background-color: #151515 !important; border-top-color: #2a2a2a !important; }
                
                /* Typography Overrides */
                h1, h2, h3 { color: #ffffff !important; }
                p, span, td, strong { color: #e0e0e0 !important; }
                .footer-text, .footer-text a { color: #a0a0a0 !important; }
                
                /* Alert Box Background Overrides */
                div[style*="background-color: #fff3cd"],
                div[style*="background-color: #d4edda"],
                div[style*="background-color: #d1ecf1"],
                div[style*="background-color: #e7f3ff"],
                div[style*="background-color: #fff9e6"] {
                    background-color: #2a2a2a !important;
                }
                
                /* Alert Box Text Overrides */
                p[style*="color: #856404"],
                p[style*="color: #155724"],
                p[style*="color: #0c5460"],
                p[style*="color: #0d47a1"],
                p[style*="color: #6c5733"] {
                    color: #e0e0e0 !important;
                }
            }
        </style>
    </head>
    <body class="wrapper-bg" style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f4f4f4;">
        <table cellpadding="0" cellspacing="0" border="0" width="100%" class="wrapper-bg" style="background-color: #f4f4f4; padding: 40px 15px;">
            <tr>
                <td align="center">
                    <table cellpadding="0" cellspacing="0" border="0" width="100%" class="card-bg" style="max-width: 600px; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin: 0 auto;">
                        <tr>
                            <td style="background-color: ' . esc_attr($primary_color) . '; padding: 30px 20px; text-align: center;">
                                <h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 700;">' . esc_html($site_name) . '</h1>
                            </td>
                        </tr>
                        
                        <tr>
                            <td style="padding: 30px 20px;">
                                ' . $content . '
                            </td>
                        </tr>
                        
                        <tr>
                            <td class="footer-bg" style="background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef;">
                                <p class="footer-text" style="margin: 0 0 10px 0; color: #6c757d; font-size: 12px;">
                                    ' . $footer_msg . '
                                </p>
                                <p class="footer-text" style="margin: 0; color: #6c757d; font-size: 12px;">
                                    <a href="' . esc_url($site_url) . '" class="footer-text" style="color: ' . esc_attr($primary_color) . '; text-decoration: none;">' . esc_html__('Visit our website', 'kosubmit-portal-lite') . '</a>
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>';
}

function kopor_template_document_requested($vars) {
    extract($vars);
    /* translators: %s: Client name */
    $hello = sprintf(esc_html__('Hello %s,', 'kosubmit-portal-lite'), esc_html($client_name));
    /* translators: 1: Entry ID, 2: Form Name */
    $msg = wp_kses_post(sprintf(__('Additional documents have been requested for your submission <strong>#%1$s</strong> (%2$s).', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('Documents Requested', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $hello . '</p>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 4px;">
        <p style="color: #856404; font-size: 14px; margin: 0; line-height: 1.5;">
            <strong>' . esc_html__('Request:', 'kosubmit-portal-lite') . '</strong><br>' . nl2br(esc_html($request_message)) . '</p>
    </div>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('Upload Documents', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_final_document_uploaded($vars) {
    extract($vars);
    /* translators: %s: Client name */
    $hello = sprintf(esc_html__('Hello %s,', 'kosubmit-portal-lite'), esc_html($client_name));
    /* translators: 1: Entry ID, 2: Form Name */
    $msg = wp_kses_post(sprintf(__('Great news! Your submission <strong>#%1$s</strong> (%2$s) has been completed, and your final documents are now available for download.', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('Your Documents Are Ready!', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $hello . '</p>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('Download Documents', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_client_document_uploaded($vars) {
    extract($vars);
    /* translators: 1: Entry ID, 2: Form Name */
    $msg = wp_kses_post(sprintf(__('A client has uploaded new documents for entry <strong>#%1$s</strong> (%2$s).', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('New Document Uploaded', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('Review Documents', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_status_updated($vars) {
    extract($vars);
    $hello = esc_html__('Hello,', 'kosubmit-portal-lite');
    $msg = wp_kses_post(sprintf(__('The status for entry <strong>#%1$s</strong> (%2$s) has been updated.', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('Status Update', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $hello . '</p>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <div style="background-color: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0; border-radius: 4px;">
        <p style="color: #0d47a1; font-size: 14px; margin: 0; line-height: 1.5;">
            <strong>' . esc_html__('Previous Status:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($old_status) . '<br>
            <strong>' . esc_html__('New Status:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($new_status) . '
        </p>
    </div>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('View Entry', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_entry_assigned($vars) {
    extract($vars);
    /* translators: %s: Staff name */
    $hello = sprintf(esc_html__('Hello %s,', 'kosubmit-portal-lite'), esc_html($staff_name));
    /* translators: 1: Entry ID, 2: Form Name */
    $msg = wp_kses_post(sprintf(__('You have been assigned to handle entry <strong>#%1$s</strong> (%2$s).', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('New Entry Assigned', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $hello . '</p>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('View Entry', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_staff_note_added($vars) {
    extract($vars);
    /* translators: 1: Note Author, 2: Entry ID */
    $msg = wp_kses_post(sprintf(__('%1$s added a new internal note to entry <strong>#%2$s</strong>.', 'kosubmit-portal-lite'), esc_html($note_author), esc_html($entry_id)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('New Note Added', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <div style="background-color: #fff9e6; border-left: 4px solid #c7ae6a; padding: 15px; margin: 20px 0; border-radius: 4px;">
        <p style="color: #6c5733; font-size: 14px; margin: 0; line-height: 1.5;">' . esc_html($note_excerpt) . '...</p>
    </div>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('View Entry', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_submission_received($vars) {
    extract($vars);
    $hello = esc_html__('Hello,', 'kosubmit-portal-lite');
    $msg = wp_kses_post(sprintf(__('A new submission has been received for the form <strong>%1$s</strong> (Entry #%2$s). It is currently unassigned.', 'kosubmit-portal-lite'), esc_html($form_name), esc_html($entry_id)));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . esc_html__('New Submission Received', 'kosubmit-portal-lite') . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $hello . '</p>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . $msg . '</p>
    <div style="background-color: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; border-radius: 4px;">
        <p style="color: #155724; font-size: 14px; margin: 0; line-height: 1.5;">
            <strong>' . esc_html__('Client Name:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($client_name) . '<br>
            <strong>' . esc_html__('Entry ID:', 'kosubmit-portal-lite') . '</strong> #' . esc_html($entry_id) . '
        </p>
    </div>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($portal_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('View & Assign Submission', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_staff_created($vars) {
    extract($vars);
    /* translators: %s: Site name */
    $hello = sprintf(esc_html__('Welcome to %s!', 'kosubmit-portal-lite'), esc_html($site_name));
    return '
    <h2 style="color: #2c3e50; font-size: 20px; margin: 0 0 20px 0;">' . $hello . '</h2>
    <p style="color: #555; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">' . esc_html__('A staff account has been created for you. Here are your login credentials:', 'kosubmit-portal-lite') . '</p>
    <div style="background-color: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0; border-radius: 4px;">
        <p style="color: #0d47a1; font-size: 14px; margin: 0; line-height: 1.5;">
            <strong>' . esc_html__('Username:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($username) . '<br>
            <strong>' . esc_html__('Password:', 'kosubmit-portal-lite') . '</strong> ' . esc_html($password) . '
        </p>
    </div>
    <p style="text-align: center; margin: 30px 0;">
        <a href="' . esc_url($login_url) . '" style="display: inline-block; background-color: ' . esc_attr(kopor_get_email_color()) . '; color: #ffffff; text-decoration: none; padding: 14px 32px; border-radius: 6px; font-weight: 600; font-size: 15px;">' . esc_html__('Log In Now', 'kosubmit-portal-lite') . '</a>
    </p>';
}

function kopor_template_staff_reassigned($vars) {
    extract($vars);
      /* translators: 1: Entry ID, 2: Form Name */
    return '<p style="color: #555; font-size: 15px;">' . wp_kses_post(sprintf(__('Entry <strong>#%1$s</strong> (%2$s) has been unassigned from you and reassigned to another team member.', 'kosubmit-portal-lite'), esc_html($entry_id), esc_html($form_name))) . '</p>';
}

function kopor_template_doc_request_deleted($vars) {
    extract($vars);
    /* translators: 1: Deleted By, 2: Entry ID */
    return '<p style="color: #555; font-size: 15px;">' . sprintf(esc_html__('%1$s has canceled a document request for entry #%2$s.', 'kosubmit-portal-lite'), esc_html($deleted_by), esc_html($entry_id)) . '</p>';
}

function kopor_template_document_deleted($vars) {
    extract($vars);
    /* translators: 1: Deleted By, 2: Entry ID */
    return '<p style="color: #555; font-size: 15px;">' . sprintf(esc_html__('%1$s has removed a document from entry #%2$s.', 'kosubmit-portal-lite'), esc_html($deleted_by), esc_html($entry_id)) . '</p>';
}

function kopor_template_staff_note_deleted($vars) {
    extract($vars);
    /* translators: 1: Deleted By, 2: Entry ID */
    return '<p style="color: #555; font-size: 15px;">' . sprintf(esc_html__('%1$s has removed a staff note from entry #%2$s.', 'kosubmit-portal-lite'), esc_html($deleted_by), esc_html($entry_id)) . '</p>';
}

function kopor_template_generic($vars) {
    return '<p style="color: #555; font-size: 15px;">' . esc_html__('You have a new notification from the portal.', 'kosubmit-portal-lite') . '</p>';
}