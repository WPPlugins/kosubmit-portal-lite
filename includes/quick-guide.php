<?php
/**
 * kosubmit portal lite - Quick Guide & Upgrade Page
 * Version: 13.0.1 (Compliant)
 * Renders the "Quick Guide" setup instructions and the dedicated "Upgrade" tab.
 */

// Exit if accessed directly
defined('ABSPATH') || die;

// Enqueue styles for the quick guide and upgrade pages
add_action('admin_enqueue_scripts', 'kopor_enqueue_quick_guide_styles');

function kopor_enqueue_quick_guide_styles($hook) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended 
    $page_id = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
    
    if ($page_id === 'kopor-quick-guide' || $page_id === 'kopor-upgrade') {
        
        // Register a reliable handle for our inline styles
        wp_register_style('kopor-guide-style', false, array(), KOPOR_VERSION);
        wp_enqueue_style('kopor-guide-style');

        $custom_css = "
            .kopor-guide-wrap { max-width: 1000px; margin: 20px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, 'Helvetica Neue', sans-serif; }
            .kopor-guide-header { background: #fff; padding: 30px; border-radius: 8px; border-left: 5px solid #0073aa; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
            .kopor-guide-header h3 { margin: 0 0 10px 0; font-size: 24px; color: #1d2327; }
            .kopor-guide-header p { margin: 0; font-size: 15px; color: #50575e; }
            
            /* Steps Grid */
            .kopor-steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
            .kopor-step-card { background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; position: relative; }
            .kopor-step-number { position: absolute; top: -15px; left: 15px; background: #0073aa; color: #fff; width: 30px; height: 30px; border-radius: 50%; text-align: center; line-height: 30px; font-weight: bold; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
            .kopor-step-card h3 { margin-top: 10px; margin-bottom: 10px; font-size: 16px; }
            .kopor-code-block { background: #f0f0f1; padding: 10px; border-radius: 3px; font-family: monospace; color: #2271b1; margin: 5px 0; display: block; }
            
            /* Comparison Table */
            .kopor-comparison-section { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
            .kopor-compare-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            .kopor-compare-table th { text-align: left; padding: 15px; border-bottom: 2px solid #eee; font-size: 16px; }
            .kopor-compare-table td { padding: 15px; border-bottom: 1px solid #eee; font-size: 15px; }
            .kopor-compare-table tr:last-child td { border-bottom: none; }
            .kopor-check { color: #28a745; font-weight: bold; }
            .kopor-cross { color: #dc3545; font-weight: bold; }
            .kopor-pro-col { background: #fdfae9; border-left: 2px solid #c7ae6a; border-right: 2px solid #c7ae6a; }
            .kopor-pro-header { color: #c7ae6a; }
            
            /* CTA */
            .kopor-cta-button { display: inline-block; text-decoration: none; background: #c7ae6a; color: #fff; padding: 12px 24px; border-radius: 4px; font-weight: 600; font-size: 15px; transition: background 0.3s; border: none; cursor: pointer; }
            .kopor-cta-button:hover { background: #b09650; color: #fff; }
        ";
        wp_add_inline_style('kopor-guide-style', $custom_css);
    }
}

/**
 * Register the dedicated Upgrade Menu Item
 */
add_action('admin_menu', 'kopor_add_upgrade_menu_item', 101);

function kopor_add_upgrade_menu_item() {
    if ( ! apply_filters( 'kopor_is_pro_active', false ) ) {
        add_submenu_page(
            'kopor-portal-settings', 
            esc_html__('Upgrade to Pro', 'kosubmit-portal-lite'),
            '<span style="color: #f56e28; font-weight: bold;">' . esc_html__('Upgrade to Pro', 'kosubmit-portal-lite') . '</span>',
            'manage_options',
            'kopor-upgrade', 
            'kopor_render_upgrade_page' 
        );
    }
}

/**
 * Render the Quick Guide Page
 */
function kopor_render_quick_guide_page() {
    ?>
    <div class="wrap kopor-guide-wrap">

        <h1 style="margin-bottom: 20px;"><?php esc_html_e('Setup Instructions', 'kosubmit-portal-lite'); ?></h1>
        <div class="notice notice-warning inline" style="margin: 0 0 25px 0; padding: 12px 15px; border-left: 4px solid #ffb900; background: #fff; box-shadow: 0 1px 1px rgba(0,0,0,0.04);">
            <p style="margin: 0; font-size: 14px;">
                <strong><?php esc_html_e('Important Caching Notice:', 'kosubmit-portal-lite'); ?></strong> 
                <?php esc_html_e('kosubmit portal lite displays real-time data and has the ability to prevent caching of the portal page so clients and staff see the latest information. However, it is recommended to exclude the portal page URL from all caching plugins (e.g., LiteSpeed, WP Rocket, W3 Total Cache) and host-level caching.', 'kosubmit-portal-lite'); ?>
            </p>
        </div>
        
        <div class="kopor-steps-grid">
            
            <div class="kopor-step-card">
                <div class="kopor-step-number">1</div>
                <h3><?php esc_html_e('User Management', 'kosubmit-portal-lite'); ?></h3>
                <p>
                <?php echo wp_kses_post( __( 'kosubmit portal lite adds 3 roles: <strong>Portal Admin</strong>, <strong>Staff</strong>, and <strong>Client</strong>.', 'kosubmit-portal-lite' ) ); ?>
                </p>
                <p class="description">
                    <?php esc_html_e('We recommend setting your default WordPress registration role to "Portal Client" under Settings > General, or mapping the role directly in your Forminator User Registration forms.', 'kosubmit-portal-lite'); ?>
                </p>
            </div>

            <div class="kopor-step-card">
                <div class="kopor-step-number">2</div>
                <h3><?php esc_html_e('Forminator Setup', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('Create your forms in Forminator. You need at least one "Main Intake Form".', 'kosubmit-portal-lite'); ?></p>
                <ul style="list-style: disc; margin-left: 20px; color: #666; font-size: 13px;">
                    <li><?php esc_html_e('Go to Portal > Integrations > Forminator.', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('Enter your Main Intake Form ID.', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('Map the essential fields (Name, Email, etc).', 'kosubmit-portal-lite'); ?></li>
                </ul>
            </div>

            <div class="kopor-step-card">
                <div class="kopor-step-number">3</div>
                <h3><?php esc_html_e('Display the Portal', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('Create a new WordPress page (e.g., "Client Portal") and paste this shortcode:', 'kosubmit-portal-lite'); ?></p>
    
                <code class="kopor-code-block">[kopor_portal]</code>
    
                <p class="description" style="margin-top: 10px;">
                 <?php esc_html_e('This single shortcode handles the view for Admins, Staff, and Clients automatically based on their login.', 'kosubmit-portal-lite'); ?>
                </p>
            </div>

            <div class="kopor-step-card">
                <div class="kopor-step-number">4</div>
                <h3><?php esc_html_e('Configure Profile Sidebar Buttons', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('In Portal > Core Settings, set up your dashboard actions:', 'kosubmit-portal-lite'); ?></p>
                <ul style="list-style: disc; margin-left: 20px; color: #666; font-size: 13px;">
                    <li><strong><?php esc_html_e('Profile Button:', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Set to your frontend user profile page if any or leave blank to show a friendly "Profile Unavailable" modal.', 'kosubmit-portal-lite'); ?></li>
                    <li><strong><?php esc_html_e('Logout Button:', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Set to your logout redirect page if any or leave blank to redirect to portal page', 'kosubmit-portal-lite'); ?></li>
                    <li><strong><?php esc_html_e('Client-Only Button:', 'kosubmit-portal-lite'); ?></strong> <?php esc_html_e('Cleint only action button. Set to your main form page or any other page where Clients need to take action. Leave blank to hide.', 'kosubmit-portal-lite'); ?></li>
                </ul>
            </div>

            <div class="kopor-step-card">
                <div class="kopor-step-number">5</div>
                <h3><?php esc_html_e('Document Management Settings', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('Link secondary forminator forms for document uploads for existing portal entries made via your main form', 'kosubmit-portal-lite'); ?></p>
                <ul style="list-style: disc; margin-left: 20px; color: #666; font-size: 13px;">
                    <li><?php esc_html_e('Create a secondary form in Forminator.', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('In Portal > Integrations > Forminator, map the secondary forms using form IDs under "Document Management Settings".', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('Users will now be able to upload documents to submit supplemental information.', 'kosubmit-portal-lite'); ?></li>
                </ul>
            </div>

            <div class="kopor-step-card">
                <div class="kopor-step-number">6</div>
                <h3><?php esc_html_e('Login, Sign-Up and User Profile Pages', 'kosubmit-portal-lite'); ?></h3>
                <p><?php esc_html_e('We recommend using Forminator to create login and sign-up forms and creating respective pages to handle user login/signup', 'kosubmit-portal-lite'); ?></p>
                <ul style="list-style: disc; margin-left: 20px; color: #666; font-size: 13px;">
                    <li><?php esc_html_e('In Portal > Core Settings, you can then enter your custom login and sign-up URLs.', 'kosubmit-portal-lite'); ?></li>
                    <li><?php esc_html_e('You can also create a profile page for users and map it to sidebar buttons as explained in step 4.', 'kosubmit-portal-lite'); ?></li>
                </ul>
            </div>
            
        </div>
        
        <?php if ( ! apply_filters( 'kopor_is_pro_active', false ) ) : ?>
        <div class="kopor-guide-header">
            <div>
            <h3><?php esc_html_e('Get more out of kosubmit portal lite with Pro', 'kosubmit-portal-lite'); ?></h3>
            <p><?php esc_html_e('Multi-Form Workflows, Integrations, white labeling, advanced settings and more.', 'kosubmit-portal-lite'); ?></p>
            </div>
            
            <a href="<?php echo esc_url(admin_url('admin.php?page=kopor-upgrade')); ?>" class="kopor-cta-button" style="background: transparent; border: 1px solid #c7ae6a; color: #c7ae6a;">
                <?php esc_html_e('View Pro Features', 'kosubmit-portal-lite'); ?>
            </a>
        </div>
        <?php endif; ?>
        
    </div>
    <?php
}

/**
 * Render the Dedicated Upgrade Page (with Comparison Table)
 */
function kopor_render_upgrade_page() {
    ?>
    <div class="wrap kopor-guide-wrap">
        
        <div class="kopor-guide-header" style="border-left-color: #c7ae6a;">
            <div>
            <h1 style="color: #c7ae6a;"><?php esc_html_e('Upgrade to kosubmit portal pro', 'kosubmit-portal-lite'); ?></h1>
            <p><?php esc_html_e('Take your client portal to the next level with Multi-Form Workflows, QuickBooks sync, and white-labeling.', 'kosubmit-portal-lite'); ?></p>
            </div>
            <?php if (class_exists('kopor_upsell')): ?>
            <a href="<?php echo esc_url( kopor_upsell::PRO_PURCHASE_URL ); ?>" target="_blank" class="kopor-cta-button">
            <?php esc_html_e('Get Pro Now', 'kosubmit-portal-lite'); ?>
            </a>
            <?php endif; ?>
        </div>

        <div class="kopor-comparison-section">
            <table class="kopor-compare-table">
                <thead>
                    <tr>
                        <th style="width: 40%;"><?php esc_html_e('Feature', 'kosubmit-portal-lite'); ?></th>
                        <th style="width: 30%;"><?php esc_html_e('Lite Version', 'kosubmit-portal-lite'); ?></th>
                        <th style="width: 30%;" class="kopor-pro-col kopor-pro-header"><?php esc_html_e('Pro Version', 'kosubmit-portal-lite'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?php esc_html_e('Unlimited Submissions & Staff', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('No arbitrary limits on your portal', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-check">✓</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('Workflow Status Tracking', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Move entries through professional stages', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-check">✓</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('Multi-Form Workflows', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Manage multiple intake forms and unique pipelines', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-cross">✕ (Single Form Only)</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓ (Unlimited Workflows)</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('Basic Email Notifications', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Default automated email templates', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-check">✓</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('Custom Email HTML & Branding', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Edit templates, inject logos, and change subjects', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-cross">✕</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('QuickBooks Online Integration', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Auto-create customers & invoices', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-cross">✕</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('White Labeling', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Custom colors, styling, & buttons', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-cross">✕</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                    <tr>
                        <td><strong><?php esc_html_e('Export & Print', 'kosubmit-portal-lite'); ?></strong><br><span class="description"><?php esc_html_e('Export to CSV and print clean entry records', 'kosubmit-portal-lite'); ?></span></td>
                        <td><span class="kopor-cross">✕</span></td>
                        <td class="kopor-pro-col"><span class="kopor-check">✓</span></td>
                    </tr>
                </tbody>
            </table>

            <div style="text-align: center; margin-top: 30px;">
                <?php if (class_exists('kopor_upsell')): ?>
                <a href="<?php echo esc_url( kopor_upsell::PRO_PURCHASE_URL ); ?>" target="_blank" class="kopor-cta-button" style="font-size: 18px; padding: 15px 40px;">
                 <?php esc_html_e('Get Pro Access Now', 'kosubmit-portal-lite'); ?>
                </a>
                <?php endif; ?>
                <p style="margin-top: 10px; color: #666;"><?php esc_html_e('Instant license delivery. 30-day money back guarantee.', 'kosubmit-portal-lite'); ?></p>
            </div>
        </div>

    </div>
    <?php
}