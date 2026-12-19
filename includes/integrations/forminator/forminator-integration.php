<?php
/**
 * Forminator Integration Tab
 * Version: 13.2.0 (Compliant Free Version)
 * Handles Forminator form integration settings and field mapping for kosubmit portal lite.
 */

// Exit if accessed directly
defined('ABSPATH') || die;

// ============================================
// SETTINGS REGISTRATION
// ============================================

add_action('admin_init', 'kopor_register_forminator_settings');

function kopor_register_forminator_settings() {
    // Main Form Configuration
    register_setting('kopor_integrations_settings_group', 'kopor_main_form_id', ['sanitize_callback' => 'absint']);
    register_setting('kopor_integrations_settings_group', 'kopor_main_form_page_id', [
        'sanitize_callback' => 'absint',
        'default' => 0
    ]);
    
    // Field Mapping
    register_setting('kopor_integrations_settings_group', 'kopor_client_name_meta', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_integrations_settings_group', 'kopor_user_id_meta', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_integrations_settings_group', 'kopor_user_email_meta', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_integrations_settings_group', 'kopor_assigned_staff_meta', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('kopor_integrations_settings_group', 'kopor_submission_status_meta', ['sanitize_callback' => 'sanitize_text_field']);
    
    // NEW: Custom Statuses (Saved as JSON for easy Repeater UI management)
    register_setting('kopor_integrations_settings_group', 'kopor_custom_statuses_json', ['sanitize_callback' => 'kopor_sanitize_custom_statuses']);
    
    // Document Management Form IDs
    register_setting('kopor_integrations_settings_group', 'kopor_upload_client_review_form_id', ['sanitize_callback' => 'absint']);
    register_setting('kopor_integrations_settings_group', 'kopor_upload_final_form_id', ['sanitize_callback' => 'absint']);
    register_setting('kopor_integrations_settings_group', 'kopor_upload_client_docs_form_id', ['sanitize_callback' => 'absint']);
}

function kopor_sanitize_custom_statuses($json) {
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return '[]';
    }
    
    $clean_statuses = [];
    foreach ($decoded as $status) {
        if (!empty($status['label']) && !empty($status['slug'])) {
            $clean_statuses[] = [
                'slug'       => sanitize_title($status['slug']),
                'label'      => sanitize_text_field($status['label']),
                'is_default' => !empty($status['is_default']) ? true : false
            ];
        }
    }
    return wp_json_encode($clean_statuses);
}

// ============================================
// TAB RENDERING
// ============================================

function kopor_render_forminator_tab() {
    ?>
    <div class="forminator-tab-content">
        
        <?php settings_errors(); ?>
        
        <form method="post" action="options.php" id="kopor-forminator-settings-form">
            <?php settings_fields('kopor_integrations_settings_group'); ?>
            
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th colspan="2">
                            <h3 style="margin-top: 0;"><?php esc_html_e('Main Form Configuration', 'kosubmit-portal-lite'); ?></h3>
                            <p style="font-weight: normal; color: #666;"><?php esc_html_e('Enter main form ID for kosubmit portal lite to track.', 'kosubmit-portal-lite'); ?></p>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Main Submission Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_main_form_id_field(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Main Form Page ID', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_main_form_page_id_field(); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th colspan="2">
                            <h3 style="margin-top: 0;"><?php esc_html_e('Custom Statuses', 'kosubmit-portal-lite'); ?></h3>
                            <p style="font-weight: normal; color: #666;"><?php esc_html_e('Define the lifecycle stages for submissions on this form. Drag to reorder. The default status is applied automatically to new entries.', 'kosubmit-portal-lite'); ?></p>
                        </th>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-left: 0;">
                            <?php kopor_render_custom_statuses_repeater(); ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th colspan="2">
                        <h3><?php esc_html_e('Forminator Field Mapping', 'kosubmit-portal-lite'); ?></h3>
                        <p><?php esc_html_e('Map Forminator field meta keys to portal functionality.', 'kosubmit-portal-lite'); ?></p>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Client Name Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_client_name_field(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('User ID Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_user_id_field(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('User Email Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_user_email_field(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Assigned Staff Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_assigned_staff_field(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Submission Status Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_status_meta_field(); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th colspan="2">
                            <h3><?php esc_html_e('Document Management Settings (Form IDs)', 'kosubmit-portal-lite'); ?></h3>
                            <p style="font-weight: normal; color: #666;"><?php esc_html_e('Enter the Forminator IDs for the dedicated upload forms. Leaving blank will disable document uploads.', 'kosubmit-portal-lite'); ?></p>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Staff Review Upload Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_upload_client_review_form_id(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Staff Final Upload Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_upload_final_form_id(); ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Client Requested Docs Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td><?php kopor_render_upload_client_docs_form_id(); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <?php submit_button(esc_html__('Save Forminator Settings', 'kosubmit-portal-lite')); ?>
        </form>
    </div>
    <?php
}

// ============================================
// FIELD RENDERING FUNCTIONS
// ============================================

function kopor_render_custom_statuses_repeater() {
    $saved_json = get_option('kopor_custom_statuses_json', '[]');
    
    // Provide default fallback if empty so the user isn't starting from scratch
    if (empty(json_decode($saved_json, true))) {
        $saved_json = wp_json_encode([
            ['slug' => 'new', 'label' => 'New', 'is_default' => true],
            ['slug' => 'in_process', 'label' => 'In Process', 'is_default' => false],
            ['slug' => 'complete', 'label' => 'Complete', 'is_default' => false]
        ]);
    }
    ?>
    <input type="hidden" name="kopor_custom_statuses_json" id="kopor_custom_statuses_json" value="<?php echo esc_attr($saved_json); ?>">
    
    <div class="kopor-status-repeater-wrapper" style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; border-radius: 4px;">
        <table class="wp-list-table widefat fixed striped" id="kopor-status-table">
            <thead>
                <tr>
                    <th style="width: 40px;"></th>
                    <th><?php esc_html_e('Status Label', 'kosubmit-portal-lite'); ?></th>
                    <th><?php esc_html_e('System Slug', 'kosubmit-portal-lite'); ?></th>
                    <th style="width: 100px; text-align: center;"><?php esc_html_e('Default', 'kosubmit-portal-lite'); ?></th>
                    <th style="width: 80px; text-align: center;"><?php esc_html_e('Action', 'kosubmit-portal-lite'); ?></th>
                </tr>
            </thead>
            <tbody id="kopor-status-tbody">
                <!-- Rows injected via JS -->
            </tbody>
        </table>
        <button type="button" id="kopor-add-status-row" class="button" style="margin-top: 15px;">
            <?php esc_html_e('+ Add Status', 'kosubmit-portal-lite'); ?>
        </button>
    </div>
    <?php
}

function kopor_render_main_form_id_field() {
    $value = get_option('kopor_main_form_id');
    echo '<input type="number" name="kopor_main_form_id" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . esc_html__('The Forminator form ID for your main client submission form.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_client_name_field() {
    $value = get_option('kopor_client_name_meta');
    echo '<input type="text" name="kopor_client_name_meta" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_user_id_field() {
    $value = get_option('kopor_user_id_meta');
    echo '<input type="text" name="kopor_user_id_meta" value="' . esc_attr($value) . '" class="regular-text" placeholder="hidden-1">';
}

function kopor_render_user_email_field() {
    $value = get_option('kopor_user_email_meta');
    echo '<input type="text" name="kopor_user_email_meta" value="' . esc_attr($value) . '" class="regular-text" placeholder="email-1">';
}

function kopor_render_assigned_staff_field() {
    $value = get_option('kopor_assigned_staff_meta');
    echo '<input type="text" name="kopor_assigned_staff_meta" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_status_meta_field() {
    $value = get_option('kopor_submission_status_meta');
    echo '<input type="text" name="kopor_submission_status_meta" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_upload_client_review_form_id() {
    $value = get_option('kopor_upload_client_review_form_id');
    echo '<input type="number" name="kopor_upload_client_review_form_id" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_upload_final_form_id() {
    $value = get_option('kopor_upload_final_form_id');
    echo '<input type="number" name="kopor_upload_final_form_id" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_upload_client_docs_form_id() {
    $value = get_option('kopor_upload_client_docs_form_id');
    echo '<input type="number" name="kopor_upload_client_docs_form_id" value="' . esc_attr($value) . '" class="regular-text">';
}

function kopor_render_main_form_page_id_field() {
    $value = get_option('kopor_main_form_page_id', 0);
    $display_value = $value ? $value : '';
    ?>
    <input type="text" value="<?php echo esc_attr($display_value); ?>" class="regular-text" readonly style="background-color: #f0f0f1; cursor: not-allowed;">
    <input type="hidden" name="kopor_main_form_page_id" value="<?php echo esc_attr($value); ?>">
    <?php
}