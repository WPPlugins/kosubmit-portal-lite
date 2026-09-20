<?php
/**
 * Request Integrations Tab
 * Version: 13.1.0 (Compliant)
 * Displays contact information and upsells premium integrations like QBO.
 */

// Exit if accessed directly
defined('ABSPATH') || die;

/**
 * Enqueue inline styles securely for the Request Tab
 */
add_action('admin_enqueue_scripts', 'kopor_request_tab_inline_styles');
function kopor_request_tab_inline_styles() {
    // Register a dummy handle (false) to attach our inline CSS to, including version
    wp_register_style('kopor-request-tab-css', false, array(), KOPOR_VERSION);
    wp_enqueue_style('kopor-request-tab-css');
    
    $custom_css = "
        .request-tab-content a {
            transition: all 0.2s ease;
        }
        .request-tab-content a:hover {
            opacity: 0.8;
        }
        .kopor-premium-upsell {
            background: #fff; 
            padding: 30px; 
            border-radius: 8px; 
            border-left: 5px solid #0073aa; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
            margin-bottom: 25px; 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-start; /* Changed from center */
            gap: 20px; /* Added gap to prevent text colliding with the button */
        }
        .kopor-premium-upsell h3 { margin: 0 0 10px 0; font-size: 24px; color: #1d2327; line-height: 1.4; }
        .kopor-premium-upsell p { margin: 0; font-size: 15px; color: #50575e; }
        .kopor-cta-button { display: inline-block; text-decoration: none; background: #c7ae6a; color: #fff; padding: 12px 24px; border-radius: 4px; font-weight: 600; font-size: 15px; transition: background 0.3s; border: none; cursor: pointer; }
        .kopor-cta-button:hover { background: #b09650; color: #fff; }

    ";
    
    wp_add_inline_style('kopor-request-tab-css', $custom_css);
}

/**
 * Render Request Integrations Tab
 */
function kopor_render_request_tab() {
    ?>
    <div class="request-tab-content">
        <div style="max-width: 800px;">
            
            <?php if ( ! apply_filters( 'kopor_is_pro_active', false ) ) : ?>
            <div class="kopor-premium-upsell">
                <div>
                <h3><?php esc_html_e('Get more out of kreativekabbage kosubmit portal lite with Pro', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('Integrations, white labeling, advanced settings and more.', 'kosubmit-portal-lite'); ?></p>
                </div>
            
                <a href="<?php echo esc_url(admin_url('admin.php?page=kopor-upgrade')); ?>" class="kopor-cta-button" style="background: transparent; border: 1px solid #c7ae6a; color: #c7ae6a;">
                <?php esc_html_e('View Pro Features', 'kosubmit-portal-lite'); ?>
                </a>
            </div>
            <?php endif; ?>

            <h2><?php esc_html_e('Request Additional Integrations', 'kosubmit-portal-lite'); ?></h2>
            
            <div style="background: #f0f6fc; border-left: 4px solid #0969da; padding: 20px; margin: 20px 0; border-radius: 4px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Contact Us', 'kosubmit-portal-lite'); ?></h3>
                <p style="font-size: 16px; line-height: 1.6;">
                    <?php esc_html_e('We\'re always looking to expand our integration capabilities! If you need integration with other platforms or services, please let us know:', 'kosubmit-portal-lite'); ?>
                </p>
                
                <p style="font-size: 18px; margin: 20px 0;">
                    <strong><?php esc_html_e('Email:', 'kosubmit-portal-lite'); ?></strong> 
                    <a href="mailto:info@kreativekabbage.com" style="color: #0969da; text-decoration: none; font-weight: 600;">
                        info@kreativekabbage.com
                    </a>
                </p>
                
                <p style="font-size: 14px; color: #666; margin-top: 20px;">
                    <?php esc_html_e('Please include:', 'kosubmit-portal-lite'); ?>
                </p>
                <ul style="font-size: 14px; color: #666;">
                    <li><?php esc_html_e('The platform/service you\'d like to integrate', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('Your specific use case or workflow needs', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('Your website URL (if applicable)', 'kosubmit-portal-lite'); ?></li>
                </ul>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #d1f2eb; border-left: 4px solid #0c5460; border-radius: 4px;">
                <h3 style="margin-top: 0; color: #0c5460;"><?php esc_html_e('Current Integrations', 'kosubmit-portal-lite'); ?></h3>
                <p style="margin: 5px 0; color: #0c5460;">
                    <strong><?php esc_html_e('Forminator (Free):', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Complete form builder integration with field mapping and automation. Available in the "Forminator" tab.', 'kosubmit-portal-lite'); ?>
                </p>
                <p style="margin: 5px 0; color: #0c5460;">
                    <strong><?php esc_html_e('QuickBooks Online (Pro):', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Available exclusively in kreativekabbage kosubmit portal lite Pro. Seamlessly sync clients and invoices.', 'kosubmit-portal-lite'); ?>
                </p>
            </div>
            
            <div style="margin-top: 30px; padding: 20px; background: white; border: 1px solid #ddd; border-radius: 4px;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Integration Ideas We\'re Exploring', 'kosubmit-portal-lite'); ?></h3>
                <p style="color: #666; margin-bottom: 15px;"><?php esc_html_e('Here are some integrations we\'re considering for future releases:', 'kosubmit-portal-lite'); ?></p>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong><?php esc_html_e('Accounting', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Xero</li>
                            <li>FreshBooks</li>
                            <li>Wave</li>
                        </ul>
                    </div>
                    
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong><?php esc_html_e('Email Marketing', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Mailchimp</li>
                            <li>ConvertKit</li>
                            <li>ActiveCampaign</li>
                        </ul>
                    </div>
                    
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong> <?php esc_html_e('Payment Processing', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Stripe</li>
                            <li>PayPal</li>
                            <li>Square</li>
                        </ul>
                    </div>
                    
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong><?php esc_html_e('Cloud Storage', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Google Drive</li>
                            <li>Dropbox</li>
                            <li>OneDrive</li>
                        </ul>
                    </div>
                    
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong><?php esc_html_e('Communication', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>Slack</li>
                            <li>Twilio (SMS)</li>
                            <li>Zoom</li>
                        </ul>
                    </div>
                    
                    <div style="padding: 15px; background: #f9f9f9; border-radius: 4px; border-left: 3px solid #0969da;">
                        <strong><?php esc_html_e('CRM', 'kosubmit-portal-lite'); ?></strong>
                        <ul style="font-size: 13px; color: #666; margin: 10px 0 0 0; padding-left: 20px;">
                            <li>HubSpot</li>
                            <li>Salesforce</li>
                            <li>Zoho CRM</li>
                        </ul>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    <?php
}