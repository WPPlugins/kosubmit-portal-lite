<?php
/**
 * Forminator Integration Tab
 * Version: 13.0.1 (Compliant Free Version)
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
    
    // Document Management Form IDs
    register_setting('kopor_integrations_settings_group', 'kopor_upload_client_review_form_id', ['sanitize_callback' => 'absint']);
    register_setting('kopor_integrations_settings_group', 'kopor_upload_final_form_id', ['sanitize_callback' => 'absint']);
    register_setting('kopor_integrations_settings_group', 'kopor_upload_client_docs_form_id', ['sanitize_callback' => 'absint']);
}

// ============================================
// TAB RENDERING
// ============================================

function kopor_render_forminator_tab() {
    ?>
    <div class="forminator-tab-content">
        
        <?php settings_errors(); ?>
        
        <form method="post" action="options.php">
            <?php
            settings_fields('kopor_integrations_settings_group');
            ?>
            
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
                        <td>
                            <?php kopor_render_main_form_id_field(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Main Form Page ID', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_main_form_page_id_field(); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th colspan="2">
                        <h3 style="margin-top: 0;"><?php esc_html_e('Forminator Field Mapping', 'kosubmit-portal-lite'); ?></h3>
                        <p><?php esc_html_e('Map Forminator field meta keys to portal functionality.', 'kosubmit-portal-lite'); ?></p>
                        <p class="description" style="margin-top: 5px;">
                        <strong><?php esc_html_e('How to find your keys:', 'kosubmit-portal-lite'); ?></strong> 
                        <?php echo wp_kses_post(__('Open your form in the Forminator builder, click on a field to edit its settings, and look for the field name (e.g., <code>name-1</code>, <code>email-1</code>, <code>hidden-1</code>). The portal requires these exact keys to know where to pull the client\'s name, email, and User ID so it can link and display submissions securely.', 'kosubmit-portal-lite')); ?>
                        </p>
                        </th>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Client Name Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_client_name_field(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('User ID Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_user_id_field(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('User Email Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_user_email_field(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Assigned Staff Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_assigned_staff_field(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Submission Status Meta Key', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_status_meta_field(); ?>
                        </td>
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
                        <td>
                            <?php kopor_render_upload_client_review_form_id(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Staff Final Upload Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_upload_final_form_id(); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Client Requested Docs Form ID', 'kosubmit-portal-lite'); ?></th>
                        <td>
                            <?php kopor_render_upload_client_docs_form_id(); ?>
                        </td>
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

function kopor_render_main_form_id_field() {
    $value = get_option('kopor_main_form_id');
    echo '<input type="number" name="kopor_main_form_id" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . esc_html__('The Forminator form ID for your main client submission form. If not set, will default to 0 and no entries will be shown.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_client_name_field() {
    $value = get_option('kopor_client_name_meta');
    echo '<input type="text" name="kopor_client_name_meta" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . esc_html__('The Forminator field meta key containing the client\'s full name (e.g., name-1).', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_user_id_field() {
    $value = get_option('kopor_user_id_meta');
    echo '<input type="text" name="kopor_user_id_meta" value="' . esc_attr($value) . '" class="regular-text" placeholder="hidden-1">';
    echo '<p class="description">';
    echo '<strong>' . esc_html__('How to set up:', 'kosubmit-portal-lite') . '</strong> ';
    echo esc_html__('In your Forminator form, add a "Hidden Field" and set its Default Value to "User Email". Enter the field name here (e.g., hidden-1).', 'kosubmit-portal-lite');
    echo '<br><em>' . esc_html__('Note: This automatically captures the email of logged-in users. Users that are not logged in (Guest), Forminator will leave this field completely blank.', 'kosubmit-portal-lite') . '</em>';
    echo '</p>';
}

function kopor_render_user_email_field() {
    $value = get_option('kopor_user_email_meta');
    echo '<input type="text" name="kopor_user_email_meta" value="' . esc_attr($value) . '" class="regular-text" placeholder="email-1">';
    echo '<p class="description">';
    echo '<strong>' . esc_html__('How to set up:', 'kosubmit-portal-lite') . '</strong> ';
    echo esc_html__('Enter the field name of the actual Email input field your users manually fill out in the form (e.g., email-1).', 'kosubmit-portal-lite');
    echo '<br><em>' . esc_html__('Note: The plugin automatically falls back to this field if the user is not logged in (Guest)', 'kosubmit-portal-lite') . '</em>';
    echo '</p>';
}

function kopor_render_assigned_staff_field() {
    $value = get_option('kopor_assigned_staff_meta');
    echo '<input type="text" name="kopor_assigned_staff_meta" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . wp_kses_post(__('The Forminator field meta key used for staff assignment (Default: <code>assigned_staff</code>).', 'kosubmit-portal-lite')) . '</p>';
    echo '<p class="description" style="margin-top: 5px;"><strong>' . esc_html__('How to setup:', 'kosubmit-portal-lite') . '</strong> ' . esc_html__('You do NOT need to add this field to your Forminator form. The portal will automatically create and manage this meta key in the database.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_status_meta_field() {
    $value = get_option('kopor_submission_status_meta');
    echo '<input type="text" name="kopor_submission_status_meta" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . wp_kses_post(__('The Forminator entry meta key used to store the current Submission Status (Default: <code>submission_status</code>).', 'kosubmit-portal-lite')) . '</p>';
    echo '<p class="description" style="margin-top: 5px;"><strong>' . esc_html__('How to setup:', 'kosubmit-portal-lite') . '</strong> ' . esc_html__('You do NOT need to add this field to your Forminator form. The portal will automatically create and manage this meta key in the database.', 'kosubmit-portal-lite') . '</p>';
}

function kopor_render_upload_client_review_form_id() {
    $value = get_option('kopor_upload_client_review_form_id');
    echo '<input type="number" name="kopor_upload_client_review_form_id" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . wp_kses_post(__('Forminator ID for Staff to upload documents for client review. (Sets status to <strong>awaiting_client_review</strong>). If not set, will default to 0 and uploads will be disabled.', 'kosubmit-portal-lite')) . '</p>';
}

function kopor_render_upload_final_form_id() {
    $value = get_option('kopor_upload_final_form_id');
    echo '<input type="number" name="kopor_upload_final_form_id" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . wp_kses_post(__('Forminator ID for Staff to upload the final document. (Sets status to <strong>complete</strong>). If not set, will default to 0 and uploads will be disabled.', 'kosubmit-portal-lite')) . '</p>';
}

function kopor_render_upload_client_docs_form_id() {
    $value = get_option('kopor_upload_client_docs_form_id');
    echo '<input type="number" name="kopor_upload_client_docs_form_id" value="' . esc_attr($value) . '" class="regular-text">';
    echo '<p class="description">' . wp_kses_post(__('Forminator ID for Client to upload requested supporting documents. (Triggered by status <strong>awaiting_client_docs</strong>). If not set, will default to 0 and uploads will be disabled.', 'kosubmit-portal-lite')) . '</p>';
}

function kopor_render_main_form_page_id_field() {
    $value = get_option('kopor_main_form_page_id', 0);
    $display_value = $value ? $value : '';
    ?>
    <input type="text" 
           value="<?php echo esc_attr($display_value); ?>" 
           class="regular-text" 
           placeholder="<?php esc_attr_e('Auto-detecting...', 'kosubmit-portal-lite'); ?>"
           readonly
           style="background-color: #f0f0f1; color: #8c8f94; cursor: not-allowed; border-color: #dcdcde;">
           
    <input type="hidden" name="kopor_main_form_page_id" value="<?php echo esc_attr($value); ?>">
    
    <p class="description" style="margin-top: 8px;">
        <strong><?php esc_html_e('Auto-Populated Field', 'kosubmit-portal-lite'); ?></strong><br>
        <?php esc_html_e('This ID is automatically detected when you embed your main submission form on a published page. Ensure you have entered the main form ID in correctly in the filed above.', 'kosubmit-portal-lite'); ?>
    </p>
    
    <?php if ($value): ?>
        <p style="color: #00a32a; font-weight: 600; font-size: 13px; margin-top: 5px;">✓ <?php esc_html_e('Form page detected successfully.', 'kosubmit-portal-lite'); ?></p>
    <?php else: ?>
        <p style="color: #d63638; font-size: 13px; margin-top: 5px;"><?php esc_html_e('Not detected yet. Embed your form on a page and publish it.', 'kosubmit-portal-lite'); ?></p>
    <?php endif; ?>
    <?php
}