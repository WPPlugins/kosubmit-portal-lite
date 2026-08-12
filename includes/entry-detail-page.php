<?php
/**
 * kosubmit portal lite - Entry Detail Page
 * Version: 13.0.2 (Compliant)
 * Renders the detail view for a specific form submission.
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || die;

add_action('template_redirect', 'kopor_maybe_show_entry_detail');

function kopor_maybe_show_entry_detail() {
    // COMPLIANCE FIX: Added wp_unslash before intval
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $entry_id = isset($_GET['entry_id']) ? intval(wp_unslash($_GET['entry_id'])) : 0;

    if ( $entry_id === 0 || !kopor_has_portal_shortcode() ) {
        return;
    }

    nocache_headers();
}

function kopor_render_entry_detail_page($entry_id) {
    global $wpdb;
    
    $kopor_inline_js = '';
    
    if (!$entry_id || !is_numeric($entry_id)) {
        return '<p class="kopor-error">' . esc_html__('Invalid entry ID.', 'kosubmit-portal-lite') . '</p>';
    }
    
    $entry_id = intval($entry_id);
    
    // FETCH FORM ID FIRST
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $entry_data = $wpdb->get_row($wpdb->prepare("
        SELECT form_id, date_created FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d
    ", $entry_id));
    
    if (!$entry_data) {
        return '<p class="kopor-error">' . esc_html__('Submission not found.', 'kosubmit-portal-lite') . '</p>';
    }
    
    $form_id = $entry_data->form_id;
    
    $current_user = wp_get_current_user();
    $roles = kopor_get_portal_roles();
    $user_roles = (array) $current_user->roles;
    
    $is_admin = current_user_can('manage_options') || in_array($roles['admin'], $user_roles);
    $is_staff = in_array($roles['staff'], $user_roles);
    $is_client = in_array($roles['client'], $user_roles);
    
    // USE DYNAMIC META KEY LOOKUPS BASED ON FORM ID
    $kopor_client_meta_key = kopor_get_form_meta_key($form_id, 'kopor_client_name_meta');
    $kopor_assigned_meta_key = kopor_get_form_meta_key($form_id, 'kopor_assigned_staff_meta');
    $kopor_status_meta_key = kopor_get_form_meta_key($form_id, 'kopor_submission_status_meta');
    $kopor_user_id_meta_key = kopor_get_form_meta_key($form_id, 'kopor_user_id_meta');
    $kopor_user_email_meta_key = kopor_get_form_meta_key($form_id, 'kopor_user_email_meta');
    
    // Check if Authentication URLs are properly configured
    $login_url = get_option('kopor_login_url');
    $signup_url = get_option('kopor_signup_url');
    $auth_configured = !empty($login_url) && !empty($signup_url);
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $meta = $wpdb->get_results($wpdb->prepare("
        SELECT meta_key, meta_value FROM {$wpdb->prefix}frmt_form_entry_meta WHERE entry_id = %d
    ", $entry_id));
    
    $meta_data = [];
    foreach ($meta as $row) {
        $meta_data[$row->meta_key] = $row->meta_value;
    }
    
    $client_name = $meta_data[$kopor_client_meta_key] ?? 'N/A';
    $assigned_staff = $meta_data[$kopor_assigned_meta_key] ?? '';
    $current_status = $meta_data[$kopor_status_meta_key] ?? 'new_application';
    $submitting_user_id = $meta_data[$kopor_user_id_meta_key] ?? 0;
    $submitting_user_email = $meta_data[$kopor_user_email_meta_key] ?? '';
    
    if ($is_client && !$is_staff && !$is_admin) {
        $is_owner = (intval($submitting_user_id) === intval($current_user->ID)) || 
                    ($submitting_user_id === $current_user->user_email) ||
                    (!empty($submitting_user_email) && $submitting_user_email === $current_user->user_email);
        
        if (!$is_owner) {
            return '<p class="kopor-error">' . esc_html__('Permission denied. You can only view your own submissions.', 'kosubmit-portal-lite') . '</p>';
        }
    }
    
    if ($is_staff && !$is_admin) {
        if ($assigned_staff !== $current_user->user_login) {
            return '<p class="kopor-error">' . esc_html__('Permission denied. This submission is not assigned to you.', 'kosubmit-portal-lite') . '</p>';
        }
    }
    
    $form = Forminator_API::get_form($form_id);
    $form_name = $form && isset($form->settings['formName']) ? $form->settings['formName'] : 'Form #' . intval($form_id);
    
    $all_statuses = kopor_get_submission_statuses();
    $status_label = $all_statuses[$current_status] ?? __('Unknown Status', 'kosubmit-portal-lite');
    
    // USE DYNAMIC SECONDARY FORM LOOKUPS
    $review_form_id = kopor_get_secondary_form_id($form_id, 'review');
    $final_form_id = kopor_get_secondary_form_id($form_id, 'final');
    $client_docs_form_id = kopor_get_secondary_form_id($form_id, 'client_docs');
    
    $linked_documents = kopor_get_linked_documents($entry_id);
    $linked_entries = kopor_get_linked_entries_enhanced($entry_id);
    
    $staff_notes = kopor_get_staff_notes($entry_id);
    $document_requests = kopor_get_document_requests($entry_id);

    ob_start();
    ?>
    
    <div class="kopor-entry-detail-page" data-entry-id="<?php echo esc_attr($entry_id); ?>" data-cache-bust="<?php echo esc_attr(time()); ?>">
    
    <div id="kopor-toast-container" class="kopor-toast-container"></div>
        
        <div class="kopor-detail-header">
            <?php 
            // Defeat aggressive browser caching by appending a fresh timestamp
            $back_url = remove_query_arg('entry_id');
            $back_url = add_query_arg('cb', time(), $back_url); 
            ?>
            <a href="<?php echo esc_url($back_url); ?>" class="kopor-btn kopor-btn-secondary kopor-back-btn">
                <?php esc_html_e('← Back to List', 'kosubmit-portal-lite'); ?>
            </a>
            <h2><?php 
                /* translators: %s: Entry ID */
                printf( esc_html__('Submission Details: Entry #%s', 'kosubmit-portal-lite'), esc_html($entry_id)); 
            ?></h2>
        </div>
        
        <div class="kopor-two-column-layout">
        
        <div class="kopor-main-column">
            
        <div class="kopor-detail-card kopor-overview-card">
            <h3><?php esc_html_e('Overview', 'kosubmit-portal-lite'); ?></h3>
            <div class="kopor-detail-grid">
                <div class="kopor-detail-item">
                    <strong><?php esc_html_e('Client Name:', 'kosubmit-portal-lite'); ?></strong>
                    <span><?php echo wp_kses_post(kopor_format_field_value($client_name)); ?></span>
                </div>
                <div class="kopor-detail-item">
                    <strong><?php esc_html_e('Form:', 'kosubmit-portal-lite'); ?></strong>
                    <span><?php echo wp_kses_post(kopor_format_field_value($form_name)); ?></span>
                </div>
                <div class="kopor-detail-item">
                    <strong><?php esc_html_e('Date Submitted:', 'kosubmit-portal-lite'); ?></strong>
                    <span><?php echo esc_html($entry_data->date_created); ?></span>
                </div>
                <div class="kopor-detail-item">
                    <strong><?php esc_html_e('Current Status:', 'kosubmit-portal-lite'); ?></strong>
                    <span class="kopor-status-badge kopor-status-<?php echo esc_attr($current_status); ?>">
                        <?php echo esc_html($status_label); ?>
                    </span>
                </div>
                <?php if ($is_admin || $is_staff): ?>
                <div class="kopor-detail-item">
                    <strong><?php esc_html_e('Assigned Staff:', 'kosubmit-portal-lite'); ?></strong>
                    <span><?php echo esc_html($assigned_staff ?: __('Unassigned', 'kosubmit-portal-lite')); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
        <div class="kopor-detail-actions">
                <?php if ( has_action('kopor_entry_detail_actions') ) : ?>
                    <?php do_action('kopor_entry_detail_actions', $entry_id); ?>
                <?php else : ?>
                    <button type="button" class="kopor-btn kopor-btn-secondary" disabled style="opacity: 0.6; cursor: not-allowed;" title="<?php esc_attr_e('Available in Pro version', 'kosubmit-portal-lite'); ?>">
                    <?php esc_html_e('Print (Pro)', 'kosubmit-portal-lite'); ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- PRO HOOK: Inject Main Column Widgets (Like QBO Invoice) -->
        <?php do_action('kopor_entry_detail_main_content', $entry_id); ?>

        <div class="kopor-collapse-controls">
            <a href="#" class="kopor-btn kopor-btn-primary kopor-expand-all"><?php esc_html_e('Expand All', 'kosubmit-portal-lite'); ?></a>
            <a href="#" class="kopor-btn kopor-btn-primary kopor-collapse-all"><?php esc_html_e('Collapse All', 'kosubmit-portal-lite'); ?></a>
        </div>
    
        <div class="kopor-detail-card kopor-submission-data-card collapsible" data-card-id="submission-data">
            <div class="kopor-card-header">
                <h3><?php esc_html_e('Submission Data', 'kosubmit-portal-lite'); ?></h3>
                <span class="kopor-collapse-icon">▼</span>
            </div>
            <div class="kopor-card-content">
                <table class="kopor-detail-table">
                <tbody>
                    <?php 
                    // Create a lookup array for fast access to submitted data
                    $meta_lookup = [];
                    foreach ($meta as $row) {
                        $meta_lookup[$row->meta_key] = $row->meta_value;
                    }
                    
                    if ($form && isset($form->fields) && is_array($form->fields)) {
                        // Loop through the actual form fields in their correct order
                        foreach ($form->fields as $field) {
                            $slug = $field->slug ?? '';
                            $type = $field->type ?? '';
                            
                            // Skip structural/display fields
                            if (in_array($type, ['html', 'page-break', 'section', 'captcha', 'hidden'])) {
                                continue;
                            }
                            
                            // Get the proper label
                            $label = kopor_get_field_label($slug, $form);
                            
                            // Get the value from our lookup array, or an empty string if it wasn't submitted
                            $raw_value = $meta_lookup[$slug] ?? '';
                            
                            // Format the value
                            $formatted_value = kopor_format_field_value($raw_value);
                            
                            // If it's completely empty, display a placeholder dash for visual consistency
                            if (empty(trim(strip_tags($formatted_value)))) {
                                $formatted_value = '<span style="color: #ccc;">—</span>';
                            }
                            ?>
                            <tr>
                                <td class="kopor-meta-key"><?php echo esc_html($label); ?></td>
                                <td class="kopor-field-value"><?php echo wp_kses_post($formatted_value); ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        // Fallback to the old method if the form object fails to load
                        foreach ($meta as $row) {
                            if (in_array($row->meta_key, [$kopor_assigned_meta_key, $kopor_status_meta_key, $kopor_user_id_meta_key, 'submission_id', get_option('kopor_submission_id_meta', 'hidden-2'), get_option('kopor_submitter_info_meta', 'hidden-3'), '_forminator_user_ip'])) {
                                continue;
                            }
                            
                            if (strpos($row->meta_key, 'kopor_staff_note_') === 0 || strpos($row->meta_key, 'kopor_doc_request_') === 0) {
                                continue;
                            }
                            ?>
                            <tr>
                                <td class="kopor-meta-key"><?php echo esc_html(kopor_get_field_label($row->meta_key, $form)); ?></td>
                                <td class="kopor-field-value"><?php echo wp_kses_post(kopor_format_field_value($row->meta_value)); ?></td>
                            </tr>
                            <?php 
                        }
                    }
                    ?>
                </tbody>
                </table>
            </div> 
        </div>
        
        <div class="kopor-detail-card kopor-linked-documents-card collapsible" data-card-id="related-documents">
            <div class="kopor-card-header">
                <h3><?php esc_html_e('Related Documents', 'kosubmit-portal-lite'); ?></h3>
                <span class="kopor-collapse-icon">▼</span>
            </div>
            <div class="kopor-card-content">
            
            <div class="kopor-linked-section">
                <p class="kopor-card-description"><?php esc_html_e('See all uploaded documents here.', 'kosubmit-portal-lite'); ?></p>
                
                <?php
                $uploaded_documents = [];
                
                if (!empty($linked_entries)) {
                    foreach ($linked_entries as $entry) {
                        if ($entry['entry_type'] !== 'document_request') {
                            $uploaded_documents[] = $entry;
                        }
                    }
                }
                
                if (empty($uploaded_documents)):
                ?>
                    <p class="kopor-empty-state"><?php esc_html_e('No documents uploaded yet.', 'kosubmit-portal-lite'); ?></p>
                <?php else: ?>
                    <table class="kopor-linked-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Document', 'kosubmit-portal-lite'); ?></th>
                                <th><?php esc_html_e('Upload Date', 'kosubmit-portal-lite'); ?></th>
                                <th><?php esc_html_e('Uploaded By', 'kosubmit-portal-lite'); ?></th>
                                <?php if ($is_admin || $is_staff): ?>
                                <th><?php esc_html_e('Action', 'kosubmit-portal-lite'); ?></th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($uploaded_documents as $doc): ?>
                                <?php if (!empty($doc['files'])): ?>
                                    <?php foreach ($doc['files'] as $file): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo esc_url($file['url']); ?>" target="_blank" class="kopor-file-link">
                                                     <?php echo esc_html($file['name']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo esc_html(gmdate('M j, Y g:i a', strtotime($doc['date_created']))); ?></td>
                                            <td><?php echo esc_html($doc['submitted_by']); ?></td>
                                            <?php if ($is_admin || $is_staff): ?>
                                            <td>
                                                <a href="<?php echo esc_url($file['url']); ?>" download class="kopor-btn kopor-btn-secondary kopor-btn-sm"><?php esc_html_e('Download', 'kosubmit-portal-lite'); ?></a>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                <?php endif; ?>
            </div>
                    
                    <!-- PRO HOOK: Inject additional document sections (like QBO Invoice) -->
                    <?php do_action('kopor_related_documents_extra', $entry_id); ?>

            </div>
        </div>

        <?php if ($is_admin || $is_staff): ?>
        <div class="kopor-detail-card kopor-doc-requests-card collapsible" data-card-id="doc-requests">
            <div class="kopor-card-header">
                <h3><?php esc_html_e('Document Request Log', 'kosubmit-portal-lite'); ?></h3>
                <span class="kopor-collapse-icon">▼</span>
            </div>
            <div class="kopor-card-content">
            <p class="kopor-card-description"><?php esc_html_e('Request additional documents from the client. The client will be notified and can view all requests.', 'kosubmit-portal-lite'); ?></p>
            
            <div class="kopor-linked-section">
                <table class="kopor-linked-table" id="kopor-doc-requests-table" style="<?php echo empty($document_requests) ? 'display:none;' : ''; ?>">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Request Message', 'kosubmit-portal-lite'); ?></th>
                        <th><?php esc_html_e('Requested Date', 'kosubmit-portal-lite'); ?></th>
                        <th><?php esc_html_e('Requested By', 'kosubmit-portal-lite'); ?></th>
                        <th style="width: 80px;"><?php esc_html_e('Action', 'kosubmit-portal-lite'); ?></th>
                    </tr>
                </thead>
                <tbody id="kopor-doc-requests-body">
                    <?php if (!empty($document_requests)): ?>
                        <?php foreach ($document_requests as $request): ?>
                        <tr data-meta-key="<?php echo esc_attr($request['meta_key']); ?>">
                            <td><?php echo wp_kses_post(nl2br(esc_html($request['request']))); ?></td>
                            <td><?php echo esc_html(gmdate('M j, Y g:i a', strtotime($request['timestamp']))); ?></td>
                            <td><?php echo esc_html($request['author_name']); ?></td>
                            <td>
                                <button class="kopor-delete-doc-request kopor-btn kopor-btn-secondary kopor-btn-sm" 
                                        data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                                        data-meta-key="<?php echo esc_attr($request['meta_key']); ?>"
                                        title="<?php esc_attr_e('Delete this request', 'kosubmit-portal-lite'); ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <p id="kopor-empty-doc-requests" class="kopor-empty-state" style="<?php echo !empty($document_requests) ? 'display:none;' : ''; ?>">
                <?php esc_html_e('No document requests have been made yet.', 'kosubmit-portal-lite'); ?>
            </p>
            </div>
        </div>
        </div>
        <?php elseif ($is_client): ?>
        <div class="kopor-detail-card kopor-document-requests-card">
            <h3><?php esc_html_e('Document Requests', 'kosubmit-portal-lite'); ?></h3>
            
            <?php if (!empty($document_requests)): ?>
            <div class="kopor-linked-section">
                <table class="kopor-linked-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Request Message', 'kosubmit-portal-lite'); ?></th>
                            <th><?php esc_html_e('Requested Date', 'kosubmit-portal-lite'); ?></th>
                            <th><?php esc_html_e('Requested By', 'kosubmit-portal-lite'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($document_requests as $request): ?>
                        <tr>
                            <td><?php echo wp_kses_post(nl2br(esc_html($request['request']))); ?></td>
                            <td><?php echo esc_html(gmdate('M j, Y g:i a', strtotime($request['timestamp']))); ?></td>
                            <td><?php echo esc_html($request['author_name']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="kopor-empty-state"><?php esc_html_e('No document requests at this time.', 'kosubmit-portal-lite'); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($is_admin || $is_staff): ?>
        <div class="kopor-detail-card kopor-staff-notes-card collapsible" data-card-id="staff-notes">
            <div class="kopor-card-header">
                <h3><?php esc_html_e('Staff Notes Log', 'kosubmit-portal-lite'); ?></h3>
                <span class="kopor-collapse-icon">▼</span>
            </div>
            <div class="kopor-card-content">
            <p class="kopor-card-description"><?php esc_html_e('Internal notes visible only to administrators and staff members.', 'kosubmit-portal-lite'); ?></p>
            
            <div class="kopor-linked-section">
                <table class="kopor-linked-table" id="kopor-staff-notes-table" style="<?php echo empty($staff_notes) ? 'display:none;' : ''; ?>">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Note', 'kosubmit-portal-lite'); ?></th>
                        <th><?php esc_html_e('Date', 'kosubmit-portal-lite'); ?></th>
                        <th><?php esc_html_e('Author', 'kosubmit-portal-lite'); ?></th>
                        <th style="width: 80px;"><?php esc_html_e('Action', 'kosubmit-portal-lite'); ?></th>
                    </tr>
                </thead>
                <tbody id="kopor-staff-notes-body">
                    <?php if (!empty($staff_notes)): ?>
                        <?php foreach ($staff_notes as $note): ?>
                        <tr data-meta-key="<?php echo esc_attr($note['meta_key']); ?>">
                            <td><?php echo wp_kses_post(nl2br(esc_html($note['note']))); ?></td>
                            <td><?php echo esc_html(gmdate('M j, Y g:i a', strtotime($note['timestamp']))); ?></td>
                            <td><?php echo esc_html($note['author_name']); ?></td>
                            <td>
                                <button class="kopor-delete-staff-note kopor-btn kopor-btn-secondary kopor-btn-sm" 
                                        data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                                        data-meta-key="<?php echo esc_attr($note['meta_key']); ?>"
                                        title="<?php esc_attr_e('Delete this note', 'kosubmit-portal-lite'); ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <p id="kopor-empty-staff-notes" class="kopor-empty-state" style="<?php echo !empty($staff_notes) ? 'display:none;' : ''; ?>">
                <?php esc_html_e('No staff notes yet.', 'kosubmit-portal-lite'); ?>
            </p>
            </div>
            
        </div>
        </div>
        <?php endif; ?>

            
            <?php if ($review_form_id && $auth_configured): ?>
            <div id="kopor-modal-review-<?php echo esc_attr($entry_id); ?>" 
                 class="kopor-hidden-form-container" 
                 data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                 data-status-on-submit="awaiting_client_review">
                <h4><?php esc_html_e('Upload for Client Review', 'kosubmit-portal-lite'); ?></h4>
                <?php echo do_shortcode('[forminator_form id="' . esc_attr($review_form_id) . '"]'); ?>
              
               <?php ob_start(); ?>
                jQuery(document).ready(function($) {
                    var entryId = <?php echo intval($entry_id); ?>;
                    
                    $('#kopor-modal-review-<?php echo esc_js($entry_id); ?>').on('DOMNodeInserted', function() {
                        var $form = $(this).find('form');
                        var $hiddenField = $form.find('input[name="submission_id"], input[name*="hidden"], input[id*="hidden-2"]');
                        if ($hiddenField.length && !$hiddenField.val()) {
                            $hiddenField.val(entryId);
                        }
                    });
                    
                    $(document).on('forminator:form:submit:success', function(event, formData) {
                        var $form = $(event.target);
                        var $container = $form.closest('[id*="kopor-modal-review"]');
                        
                        if ($container.length) {
                            event.preventDefault();
                            event.stopPropagation();
                            $form.find('.forminator-response-message').hide();
                            
                            $.ajax({
                                url: kopor_ajax.ajaxurl,
                                type: 'POST',
                                cache: false,
                                data: {
                                    action: 'kopor_update_submission_status',
                                    nonce: kopor_ajax.v5_nonce,
                                    entry_id: entryId,
                                    new_status: 'awaiting_client_review'
                                },
                                success: function(response) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Document uploaded for client review successfully!', 'success');
                                    }
                                    
                                    var $statusBadge = $('.kopor-overview-card .kopor-status-badge');
                                    if ($statusBadge.length) {
                                        $statusBadge
                                            .removeClass(function(index, className) {
                                                return (className.match(/\bkopor-status-\S+/g) || []).join(' ');
                                            })
                                            .addClass('kopor-status-badge kopor-status-awaiting_client_review')
                                            .text('Awaiting Client Review/Sign (75%)');
                                    }
                                    
                                    $('html, body').css({
                                        'overflow': 'hidden',
                                        'position': 'fixed',
                                        'width': '100%'
                                    });
                                    
                                    setTimeout(function() {
                                        window.location.href = window.location.href.split('#')[0] + '#documents-uploaded';
                                        window.location.reload();
                                    }, 1500);
                                },
                                error: function(xhr, status, error) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Document uploaded but status update failed. Please refresh.', 'error');
                                    }
                                    setTimeout(function() {
                                        $('.kopor-modal-close').click();
                                    }, 2000);
                                }
                            });
                        }
                    });
                });
                <?php $kopor_inline_js .= ob_get_clean(); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($final_form_id && $auth_configured): ?>
            <div id="kopor-modal-final-<?php echo esc_attr($entry_id); ?>" 
                 class="kopor-hidden-form-container" 
                 data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                 data-status-on-submit="complete">
                <h4><?php esc_html_e('Upload Final Document', 'kosubmit-portal-lite'); ?></h4>
                <?php echo do_shortcode('[forminator_form id="' . esc_attr($final_form_id) . '"]'); ?>
                
                <?php ob_start(); ?>
                jQuery(document).ready(function($) {
                    var entryId = <?php echo intval($entry_id); ?>;
                    
                    $('#kopor-modal-final-<?php echo esc_js($entry_id); ?>').on('DOMNodeInserted', function() {
                        var $form = $(this).find('form');
                        var $hiddenField = $form.find('input[name="submission_id"], input[name*="hidden"], input[id*="hidden-2"]');
                        if ($hiddenField.length && !$hiddenField.val()) {
                            $hiddenField.val(entryId);
                        }
                    });
                    
                    $(document).on('forminator:form:submit:success', function(event, formData) {
                        var $form = $(event.target);
                        var $container = $form.closest('[id*="kopor-modal-final"]');
                        
                        if ($container.length) {
                            event.preventDefault();
                            event.stopPropagation();
                            $form.find('.forminator-response-message').hide();
                            
                            $.ajax({
                                url: kopor_ajax.ajaxurl,
                                type: 'POST',
                                cache: false,
                                data: {
                                    action: 'kopor_update_submission_status',
                                    nonce: kopor_ajax.v5_nonce,
                                    entry_id: entryId,
                                    new_status: 'complete'
                                },
                                success: function(response) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Final document uploaded successfully! Submission marked as Complete.', 'success');
                                    }
                                    
                                    var $statusBadge = $('.kopor-overview-card .kopor-status-badge');
                                    if ($statusBadge.length) {
                                        $statusBadge
                                            .removeClass(function(index, className) {
                                                return (className.match(/\bkopor-status-\S+/g) || []).join(' ');
                                            })
                                            .addClass('kopor-status-badge kopor-status-complete')
                                            .text('Complete (100%)');
                                    }
                                    
                                    $('html, body').css({
                                        'overflow': 'hidden',
                                        'position': 'fixed',
                                        'width': '100%'
                                    });
                                    
                                    setTimeout(function() {
                                        window.location.href = window.location.href.split('#')[0] + '#documents-uploaded';
                                        window.location.reload();
                                    }, 1500);
                                },
                                error: function(xhr, status, error) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Document uploaded but status update failed. Please refresh.', 'error');
                                    }
                                    setTimeout(function() {
                                        $('.kopor-modal-close').click();
                                    }, 2000);
                                }
                            });
                        }
                    });
                });
                <?php $kopor_inline_js .= ob_get_clean(); ?>
            </div>
            <?php endif; ?>
            
       <?php if ($is_client && $auth_configured && $client_docs_form_id && ($current_status === 'awaiting_client_docs' || !empty($document_requests))): ?>
        <div class="kopor-detail-card kopor-client-upload-card">
            <?php if ($current_status === 'awaiting_client_docs'): ?>
                <h3><?php esc_html_e('Action Required: Upload Documents', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('Please upload the requested documents below:', 'kosubmit-portal-lite'); ?></p>
                <button class="kopor-modal-trigger kopor-btn kopor-btn-primary" 
                        data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                        data-target="#kopor-modal-client-docs-<?php echo esc_attr($entry_id); ?>">
                    <?php esc_html_e('Upload Requested Documents', 'kosubmit-portal-lite'); ?>
                </button>
            <?php else: ?>
                <h3><?php esc_html_e('Upload Additional Documents', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('No documents are currently requested. You can still upload additional supporting documents if needed.', 'kosubmit-portal-lite'); ?></p>
                <button class="kopor-modal-trigger kopor-btn kopor-btn-secondary" 
                        data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                        data-target="#kopor-modal-client-docs-<?php echo esc_attr($entry_id); ?>">
                    <?php esc_html_e('Upload Additional Documents', 'kosubmit-portal-lite'); ?>
                </button>
            <?php endif; ?>
            
            <div id="kopor-modal-client-docs-<?php echo esc_attr($entry_id); ?>" 
                 class="kopor-hidden-form-container" 
                 data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                 data-status-on-submit="docs_under_review">
                <h4><?php esc_html_e('Upload Documents', 'kosubmit-portal-lite'); ?></h4>
                <?php echo do_shortcode('[forminator_form id="' . esc_attr($client_docs_form_id) . '"]'); ?>
              
               <?php ob_start(); ?>
                jQuery(document).ready(function($) {
                    var entryId = <?php echo intval($entry_id); ?>;
                    
                    $('#kopor-modal-client-docs-<?php echo esc_js($entry_id); ?>').on('DOMNodeInserted', function() {
                        var $form = $(this).find('form');
                        var $hiddenField = $form.find('input[name="submission_id"], input[name*="hidden"], input[id*="hidden-2"]');
                        if ($hiddenField.length && !$hiddenField.val()) {
                            $hiddenField.val(entryId);
                        }
                        
                        var $submitterField = $form.find('input[name*="hidden-3"]');
                        if ($submitterField.length && !$submitterField.val()) {
                            $submitterField.val('<?php echo esc_js($current_user->user_email); ?>');
                        }
                    });

                    $(document).on('forminator:form:submit:success', function(event, formData) {
                        var $form = $(event.target);
                        var $container = $form.closest('[id*="kopor-modal-client-docs"]');
                        
                        if ($container.length) {
                            event.preventDefault();
                            event.stopPropagation();
                            $form.find('.forminator-response-message').hide();
                            
                            $.ajax({
                                url: kopor_ajax.ajaxurl,
                                type: 'POST',
                                cache: false,
                                data: {
                                    action: 'kopor_update_submission_status',
                                    nonce: kopor_ajax.v5_nonce,
                                    entry_id: entryId,
                                    new_status: 'docs_under_review'
                                },
                                success: function(response) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Documents uploaded successfully! Your submission is now under review.', 'success');
                                    }
                                    
                                    var $statusBadge = $('.kopor-overview-card .kopor-status-badge');
                                    if ($statusBadge.length) {
                                        $statusBadge
                                            .removeClass(function(index, className) {
                                                return (className.match(/\bkopor-status-\S+/g) || []).join(' ');
                                            })
                                            .addClass('kopor-status-badge kopor-status-docs_under_review')
                                            .text('Documents Under Review (50%)');
                                    }
                                    
                                    $('html, body').css({
                                        'overflow': 'hidden',
                                        'position': 'fixed',
                                        'width': '100%'
                                    });
                                    
                                    setTimeout(function() {
                                        window.location.href = window.location.href.split('#')[0] + '#documents-uploaded';
                                        window.location.reload();
                                    }, 1500);
                                },
                                error: function(xhr, status, error) {
                                    if(typeof hlShowToast === 'function') {
                                        koporShowToast('Documents uploaded but status update failed. Please refresh.', 'error');
                                    }
                                    setTimeout(function() {
                                        $('.kopor-modal-close').click();
                                    }, 2000);
                                }
                            });
                        }
                    });
                });
                <?php $kopor_inline_js .= ob_get_clean(); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php ob_start(); ?>
        jQuery(document).ready(function($) {
            
            $('.kopor-collapse-all').on('click', function(event) {
                event.preventDefault();
                $('.kopor-detail-card.collapsible').each(function() {
                    var $card = $(this);
                    var $content = $card.find('.kopor-card-content');
                    var $icon = $card.find('.kopor-collapse-icon');
                    var cardId = $card.attr('data-card-id');
                    
                    $content.slideUp(300);
                    $icon.addClass('collapsed');
                    localStorage.setItem('kopor_card_' + cardId, 'collapsed');
                });
            });

            $('.kopor-expand-all').on('click', function(event) {
                event.preventDefault();
                $('.kopor-detail-card.collapsible').each(function() {
                    var $card = $(this);
                    var $content = $card.find('.kopor-card-content');
                    var $icon = $card.find('.kopor-collapse-icon');
                    var cardId = $card.attr('data-card-id');
                    
                    $content.slideDown(300);
                    $icon.removeClass('collapsed');
                    localStorage.setItem('kopor_card_' + cardId, 'expanded');
                });
            });
            
            $('.kopor-detail-card.collapsible .kopor-card-header').on('click', function(e) {
                if ($(e.target).is('a, button, input, select')) {
                    return;
                }
                
                var $card = $(this).closest('.kopor-detail-card');
                var $content = $card.find('.kopor-card-content');
                var $icon = $(this).find('.kopor-collapse-icon');
                
                $content.slideToggle(300);
                $icon.toggleClass('collapsed');
                
                var cardId = $card.attr('data-card-id');
                var isCollapsed = !$icon.hasClass('collapsed'); 
                
                setTimeout(function() {
                      var isHidden = $content.is(':hidden');
                      localStorage.setItem('kopor_card_' + cardId, isHidden ? 'collapsed' : 'expanded');
                }, 350);
            });
            
            $('.kopor-detail-card.collapsible').each(function() {
                var $card = $(this);
                var cardId = $card.attr('data-card-id');
                var savedState = localStorage.getItem('kopor_card_' + cardId);
                
                if (savedState === 'collapsed') {
                    $card.find('.kopor-card-content').hide();
                    $card.find('.kopor-collapse-icon').addClass('collapsed');
                }
            });
            
            if (window.location.hash === '#documents-uploaded') {
                setTimeout(function() {
                    var $documentsSection = $('.kopor-linked-documents-card');
                    if ($documentsSection.length) {
                        $('html, body').animate({
                            scrollTop: $documentsSection.offset().top - 100
                        }, 800, function() {
                            $documentsSection.css({
                                'box-shadow': '0 0 20px rgba(199, 174, 106, 0.6)',
                                'transition': 'box-shadow 0.3s ease'
                            });
                            
                            setTimeout(function() {
                                $documentsSection.css('box-shadow', '');
                            }, 2000);
                        });
                        
                        setTimeout(function() {
                            history.replaceState(null, null, window.location.pathname + window.location.search);
                        }, 1500);
                    }
                }, 500);
            }
        });
        <?php $kopor_inline_js .= ob_get_clean(); ?>

        
    </div> <div class="kopor-sidebar-column">
            <div class="kopor-sidebar-sticky">
                
                
                <?php echo wp_kses_post(kopor_render_sidebar_profile()); ?>
                
                <?php if ($is_client): ?>
                <div class="kopor-sidebar-card">
                    <h3><?php esc_html_e('Submission Status', 'kosubmit-portal-lite'); ?></h3>
                    <div class="kopor-status-info">
                        <div class="kopor-status-current">
                            <strong><?php esc_html_e('Current Status:', 'kosubmit-portal-lite'); ?></strong>
                            <span class="kopor-status-badge kopor-status-<?php echo esc_attr($current_status); ?>">
                                <?php echo esc_html($status_label); ?>
                            </span>
                        </div>
                        <div class="kopor-status-date kopor-meta-divider">
                            <strong><?php esc_html_e('Submitted:', 'kosubmit-portal-lite'); ?></strong><br>
                            <span><?php echo esc_html(gmdate('F j, Y', strtotime($entry_data->date_created))); ?></span>
                        </div>
                        <?php if ($assigned_staff && ($is_admin || $is_staff)): ?>
                        <div class="kopor-status-staff kopor-meta-divider">
                            <strong><?php esc_html_e('Assigned To:', 'kosubmit-portal-lite'); ?></strong><br>
                            <span><?php echo esc_html($assigned_staff); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($is_admin): ?>
                <div class="kopor-sidebar-card">
                    <h3><?php esc_html_e('Admin Controls', 'kosubmit-portal-lite'); ?></h3>
                    <form id="kopor-admin-controls-form-<?php echo esc_attr($entry_id); ?>" class="kopor-admin-controls-form">
                        <input type="hidden" name="entry_id" value="<?php echo esc_attr($entry_id); ?>">
                        
                        <div class="kopor-control-group">
                            <label><?php esc_html_e('Assign Staff:', 'kosubmit-portal-lite'); ?></label>
                            <?php
                            $staff_users = get_users([
                                'role' => $roles['staff'],
                                'fields' => ['user_login', 'display_name']
                            ]);
                            ?>
                            <select name="assigned_staff" class="kopor-input kopor-assign-select-manual" data-entry-id="<?php echo esc_attr($entry_id); ?>">
                                <option value=""><?php esc_html_e('-- Unassigned --', 'kosubmit-portal-lite'); ?></option>
                                <?php foreach ($staff_users as $staff_user): ?>
                                    <option value="<?php echo esc_attr($staff_user->user_login); ?>" <?php selected($assigned_staff, $staff_user->user_login); ?>>
                                        <?php echo esc_html($staff_user->display_name ? $staff_user->display_name : $staff_user->user_login); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="kopor-control-group">
                            <label><?php esc_html_e('Change Status:', 'kosubmit-portal-lite'); ?></label>
                            <select name="submission_status" class="kopor-input kopor-status-select-manual" data-entry-id="<?php echo esc_attr($entry_id); ?>">
                                <?php foreach ($all_statuses as $slug => $label): ?>
                                    <option value="<?php echo esc_attr($slug); ?>" <?php selected($current_status, $slug); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="button" 
                                class="kopor-btn kopor-btn-primary kopor-save-admin-controls" 
                                data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                                data-assign-nonce="<?php echo esc_attr(wp_create_nonce('kopor_ajax_assign')); ?>" 
                                data-status-nonce="<?php echo esc_attr(wp_create_nonce('kopor_v5_nonce_action')); ?>">
                            <?php esc_html_e('Save Changes', 'kosubmit-portal-lite'); ?>
                        </button>
                        <span id="admin-controls-status-<?php echo esc_attr($entry_id); ?>" class="kopor-save-status"></span>
                    </form>
                </div>
                <?php endif; ?>
                
            <?php if ($is_admin || $is_staff): ?>
            <?php do_action('kopor_entry_detail_sidebar', intval($entry_id)); ?>
            <?php endif; ?>
                
                <?php if ($is_admin || $is_staff): ?>
                
                <!-- Add Document Request Sidebar Card -->
                <div class="kopor-sidebar-card">
                    <h3><?php esc_html_e('Request Documents', 'kosubmit-portal-lite'); ?></h3>
                    <?php if (!$auth_configured || empty($client_docs_form_id)): ?>
                        <div style="background: #fff3cd; border-left: 4px solid #856404; padding: 12px; border-radius: 4px; font-size: 13px; color: #856404; margin-bottom: 10px;">
                            <strong><?php esc_html_e('Setup Required', 'kosubmit-portal-lite'); ?></strong><br>
                            <?php esc_html_e('Client upload form or authentication URLs are not configured. To enable document requests, please contact your site administrator.', 'kosubmit-portal-lite'); ?>
                        </div>
                    <?php else: ?>
                        <form class="kopor-doc-request-form" data-entry-id="<?php echo esc_attr($entry_id); ?>">
                            <textarea class="kopor-input" name="kopor_doc_request_text" rows="4" placeholder="<?php esc_attr_e('Type your request to the client here...', 'kosubmit-portal-lite'); ?>" required></textarea>
                            <button type="button" class="kopor-btn kopor-btn-primary kopor-add-doc-request-btn" data-entry-id="<?php echo esc_attr($entry_id); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('kopor_v5_nonce_action')); ?>"><?php esc_html_e('Send Request', 'kosubmit-portal-lite'); ?></button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="kopor-sidebar-card">
                    <h3><?php esc_html_e('Add Staff Note', 'kosubmit-portal-lite'); ?></h3>
                    <form class="kopor-notes-form" data-entry-id="<?php echo esc_attr($entry_id); ?>">
                        <textarea class="kopor-input" name="kopor_staff_notes" rows="4" placeholder="<?php esc_attr_e('Type your internal note here...', 'kosubmit-portal-lite'); ?>" required></textarea>
                        <button type="button" class="kopor-btn kopor-btn-primary kopor-add-note-btn" data-entry-id="<?php echo esc_attr($entry_id); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('kopor_v5_nonce_action')); ?>"><?php esc_html_e('Add Note', 'kosubmit-portal-lite'); ?></button>
                    </form>
                </div>
                
                <div class="kopor-sidebar-card">
                    <h3><?php esc_html_e('Upload Documents', 'kosubmit-portal-lite'); ?></h3>
                    <div class="kopor-sidebar-upload-buttons">
                        
                        <?php if (!$auth_configured): ?>
                            <div style="background: #fff3cd; border-left: 4px solid #856404; padding: 12px; border-radius: 4px; font-size: 13px; color: #856404; margin-bottom: 10px;">
                                <strong><?php esc_html_e('Setup Required', 'kosubmit-portal-lite'); ?></strong><br>
                                <?php esc_html_e('Authentication URLs are not configured. To enable document uploads, please contact your site/system administrator.', 'kosubmit-portal-lite'); ?>
                            </div>
                            
                        <?php elseif (!$review_form_id && !$final_form_id): ?>
                            <div style="background: #fff3cd; border-left: 4px solid #856404; padding: 12px; border-radius: 4px; font-size: 13px; color: #856404; margin-bottom: 10px;">
                                <strong><?php esc_html_e('Setup Required', 'kosubmit-portal-lite'); ?></strong><br>
                                <?php esc_html_e('Upload forms are not configured. Please contact your site/system administrator.', 'kosubmit-portal-lite'); ?>
                            </div>
                            
                        <?php else: ?>
                        
                            <?php if ($review_form_id): ?>
                            <button class="kopor-modal-trigger kopor-btn kopor-btn-secondary" 
                                    data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                                    data-target="#kopor-modal-review-<?php echo esc_attr($entry_id); ?>">
                                <?php esc_html_e('For Client Review', 'kosubmit-portal-lite'); ?>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($final_form_id): ?>
                            <button class="kopor-modal-trigger kopor-btn kopor-btn-primary" 
                                    data-entry-id="<?php echo esc_attr($entry_id); ?>" 
                                    data-target="#kopor-modal-final-<?php echo esc_attr($entry_id); ?>">
                                 <?php esc_html_e('Upload Final', 'kosubmit-portal-lite'); ?>
                            </button>
                            <?php endif; ?>
                            
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
            </div> </div> </div> </div> 
    
            <?php
    if (!empty($kopor_inline_js)) {
        // Register a safe, empty script handle in the footer to compliantly attach our inline JS
        wp_register_script('kopor-entry-detail-js', false, ['jquery'], false, true);
        wp_enqueue_script('kopor-entry-detail-js');
        wp_add_inline_script('kopor-entry-detail-js', $kopor_inline_js, 'after');
    }

    return ob_get_clean();
}

function kopor_get_linked_documents($entry_id) {
    $documents = [];
    
    $args = [
        'post_type' => 'kopor_document',
        'posts_per_page' => -1,
        'meta_key' => 'kopor_entry_id_link',
        'meta_value' => intval($entry_id),
        'orderby' => 'date',
        'order' => 'DESC'
    ];
    
    $doc_posts = get_posts($args);
    
    foreach ($doc_posts as $doc_post) {
        $attachment_id = get_post_meta($doc_post->ID, 'kopor_document_attachment_id', true);
        $doc_type = get_post_meta($doc_post->ID, 'kopor_document_type', true);
        
        $doc_type_labels = [
            'client_requested_docs' => __('Client Uploaded Documents', 'kosubmit-portal-lite'),
            'staff_review_upload' => __('Staff Review Document', 'kosubmit-portal-lite'),
            'staff_final_upload' => __('Final Document', 'kosubmit-portal-lite'),
            'review' => __('Review Document', 'kosubmit-portal-lite'),
            'final' => __('Final Document', 'kosubmit-portal-lite')
        ];
        
        $doc_type_label = $doc_type_labels[$doc_type] ?? ucwords(str_replace('_', ' ', $doc_type));
        
        if ($attachment_id) {
            $file_url = wp_get_attachment_url($attachment_id);
            $file_name = basename(get_attached_file($attachment_id));
            
            $documents[] = [
                'post_id' => $doc_post->ID,
                'file_name' => $file_name,
                'file_url' => $file_url,
                'document_type' => $doc_type,
                'document_type_label' => $doc_type_label,
                'upload_date' => $doc_post->post_date
            ];
        }
    }
    
    return $documents;
}

function kopor_get_linked_entries_enhanced($entry_id) {
    global $wpdb;
    
    $entries = [];
    
    $kopor_submission_id_meta_key = get_option('kopor_submission_id_meta', 'hidden-2');
    $submitter_info_meta_key = get_option('kopor_submitter_info_meta', 'hidden-3');
    $request_docs_form_id = null; 
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $linked_entry_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT entry_id FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE meta_key = %s AND meta_value = %s",
        $kopor_submission_id_meta_key,
        intval($entry_id)
    ));
    
    if (empty($linked_entry_ids)) {
        return $entries;
    }
    
    foreach ($linked_entry_ids as $linked_id) {
        if ($linked_id == $entry_id) {
            continue;
        }
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $entry_data = $wpdb->get_row($wpdb->prepare(
            "SELECT entry_id, form_id, date_created FROM {$wpdb->prefix}frmt_form_entry WHERE entry_id = %d",
            $linked_id
        ));
        
        if ($entry_data) {
            $form = Forminator_API::get_form($entry_data->form_id);
            $form_name = $form ? $form->name : 'Form #' . intval($entry_data->form_id);
            
            $submitted_by = __('Unknown', 'kosubmit-portal-lite');
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $submitter_email = $wpdb->get_var($wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
                 WHERE entry_id = %d AND meta_key = %s",
                $linked_id,
                $submitter_info_meta_key
            ));
            
            if ($submitter_email && !empty($submitter_email)) {
                $user = get_user_by('email', $submitter_email);
                if ($user) {
                    $submitted_by = $user->display_name;
                } else {
                    $submitted_by = $submitter_email;
                }
           } else {
                // First try the hidden field
                $submitter_identifier = $wpdb->get_var($wpdb->prepare(
                    "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
                      WHERE entry_id = %d AND meta_key = %s",
                    $linked_id,
                    get_option('kopor_user_id_meta', 'hidden-1')
                ));
                
                // Fallback to the email field if hidden field is blank
                if (empty($submitter_identifier)) {
                    $submitter_identifier = $wpdb->get_var($wpdb->prepare(
                        "SELECT meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
                          WHERE entry_id = %d AND meta_key = %s",
                        $linked_id,
                        get_option('kopor_user_email_meta', 'email-1')
                    ));
                }
                
                if (filter_var($submitter_identifier, FILTER_VALIDATE_EMAIL)) {
                    $submitted_by = $submitter_identifier;
                } else if ($submitter_identifier) {
                    $user = get_userdata($submitter_identifier);
                    if ($user) {
                        $submitted_by = $user->display_name;
                    }
                }
            }
            
            $entry_type = 'uploaded_document';
            $files = [];
            $request_message = '';
            
            if ($request_docs_form_id && intval($entry_data->form_id) === intval($request_docs_form_id)) {
                $entry_type = 'document_request';
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $all_meta = $wpdb->get_results($wpdb->prepare(
                    "SELECT meta_key, meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
                      WHERE entry_id = %d",
                    $linked_id
                ));
                
                foreach ($all_meta as $meta_row) {
                    if (strpos($meta_row->meta_key, 'textarea') !== false || 
                        strpos($meta_row->meta_key, 'message') !== false ||
                        strpos($meta_row->meta_key, 'text-') !== false) {
                        $request_message = $meta_row->meta_value;
                        break;
                    }
                }
            } else {
                $files = kopor_extract_files_from_entry($linked_id);
            }
            
            $entries[] = [
                'entry_id' => $entry_data->entry_id,
                'form_id' => $entry_data->form_id,
                'form_name' => $form_name,
                'date_created' => $entry_data->date_created,
                'submitted_by' => $submitted_by,
                'entry_type' => $entry_type,
                'files' => $files,
                'request_message' => $request_message
            ];
        }
    }
    
    return $entries;
}

function kopor_extract_files_from_entry($entry_id) {
    global $wpdb;
    
    $files = [];
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $all_meta = $wpdb->get_results($wpdb->prepare(
        "SELECT meta_key, meta_value FROM {$wpdb->prefix}frmt_form_entry_meta 
         WHERE entry_id = %d",
        intval($entry_id)
    ));
    
    foreach ($all_meta as $meta_row) {
        if (strpos($meta_row->meta_key, 'upload-') !== false) {
            $value = maybe_unserialize($meta_row->meta_value);
            
            if (is_array($value) && isset($value['file'])) {
                $files[] = [
                    'name' => isset($value['file']['file_name']) ? $value['file']['file_name'] : basename($value['file']['file_url']),
                    'url' => $value['file']['file_url']
                ];
            } elseif (is_numeric($value)) {
                $attachment_url = wp_get_attachment_url($value);
                if ($attachment_url) {
                    $files[] = [
                        'name' => basename(get_attached_file($value)),
                        'url' => $attachment_url
                    ];
                }
            }
        }
    }
    
    return $files;
}

function kopor_format_field_value($value) {
    // Suppress notices during unserialization
    $unserialized = @maybe_unserialize($value);
    
    if (is_array($unserialized)) {
        $extracted_links = [];
        $extracted_text = [];
        
        // Strategy 1: Check for Forminator's specific file upload structure
        if (isset($unserialized['file'])) {
            $file_data = $unserialized['file'];
            
            // Handle multi-file arrays
            if (isset($file_data['file_url']) && is_array($file_data['file_url'])) {
                foreach ($file_data['file_url'] as $index => $url) {
                    if (is_scalar($url)) {
                        // Try to get the matching file name, fallback to basename
                        $name = isset($file_data['file_name'][$index]) && is_scalar($file_data['file_name'][$index]) 
                            ? $file_data['file_name'][$index] 
                            : basename((string)$url);
                        
                        $extracted_links[] = '<a href="' . esc_url((string)$url) . '" target="_blank" class="kopor-file-link"> ' . esc_html($name) . '</a>';
                    }
                }
            } 
            // Handle single file uploads
            elseif (isset($file_data['file_url']) && is_scalar($file_data['file_url'])) {
                $url = (string)$file_data['file_url'];
                $name = isset($file_data['file_name']) && is_scalar($file_data['file_name']) 
                    ? (string)$file_data['file_name'] 
                    : basename($url);
                
                $extracted_links[] = '<a href="' . esc_url($url) . '" target="_blank" class="kopor-file-link"> ' . esc_html($name) . '</a>';
            }
        } 
        
        // Strategy 2: Standard array (like checkboxes, multi-selects)
        if (empty($extracted_links)) {
            // Use array_walk_recursive to dig into nested arrays safely
            array_walk_recursive($unserialized, function($item, $key) use (&$extracted_text) {
                // Ignore internal Forminator keys we don't want to display
                if (in_array($key, ['file_id', 'file_path', 'post_id'])) return;
                
                if (is_scalar($item) && $item !== '') {
                    $extracted_text[] = (string)$item;
                }
            });
            
            // Remove duplicates and empty values, then comma separate
            $filtered_text = array_unique(array_filter($extracted_text));
            return esc_html(implode(', ', $filtered_text));
        }
        
        // If we found file links, return them separated by a line break
        return implode('<br>', array_unique(array_filter($extracted_links)));
    }
    
    // Fallback for standard string values
    $cleaned = wp_strip_all_tags((string)$value);
    $cleaned = html_entity_decode($cleaned, ENT_QUOTES, 'UTF-8');
    
    // Check if the string itself happens to be a URL (sometimes Forminator saves single files as raw URLs)
    if (filter_var($cleaned, FILTER_VALIDATE_URL)) {
         return '<a href="' . esc_url($cleaned) . '" target="_blank" class="kopor-file-link"> ' . esc_html(basename($cleaned)) . '</a>';
    }
    
    return nl2br(esc_html($cleaned));
}

function kopor_get_field_label($meta_key, $form = null) {
    if (strpos($meta_key, 'kopor_qbo_') === 0) {
        $label = str_replace('kopor_qbo_', '', $meta_key);
        $label = ucwords(str_replace('_', ' ', $label));
        return 'QBO ' . $label;
    }
    
    // Check if we have the form object to look up the real label
    if ($form && isset($form->fields) && is_array($form->fields)) {
        foreach ($form->fields as $field) {
            if (isset($field->slug) && $field->slug === $meta_key) {
                // Try to get the label from the field object directly
                if (property_exists($field, 'field_label') && !empty($field->field_label)) {
                    return $field->field_label;
                }
                
                // Fallback for complex Forminator field objects
                try {
                    $reflection = new ReflectionClass($field);
                    if ($reflection->hasProperty('raw')) {
                        $raw_property = $reflection->getProperty('raw');
                        $raw_property->setAccessible(true);
                        $raw = $raw_property->getValue($field);
                        
                        // Check for standard label
                        if (isset($raw['field_label']) && !empty($raw['field_label'])) {
                            return $raw['field_label'];
                        }
                        
                        // Check for title (used in some field types like sections)
                        if (isset($raw['title']) && !empty($raw['title'])) {
                            return $raw['title'];
                        }
                    }
                } catch (Exception $e) {
                    // Fail silently and fall back to formatting the slug
                }
            }
        }
    }
    
    // Fallback: Format the raw slug (e.g., 'text-1' -> 'Text 1')
    return ucwords(str_replace(['-', '_'], ' ', $meta_key));
}