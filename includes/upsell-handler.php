<?php
/**
 * kosubmit portal lite - Upsell & Premium Link Handler
 * Version: 13.0.1 (Compliant)
 * Provides purchase links and compliant upsell banners for the Free version.
 * (Arbitrary trialware limits removed per WP.org guidelines).
 */

// Exit if accessed directly
defined('ABSPATH') || die;

class kopor_upsell {

    const PRO_PURCHASE_URL = 'https://kreativekabbage.com/kosubmit-client-portal-plugin/#buynow';

    /**
     * Get the URL for upgrading to Pro.
     * * @return string
     */
    public static function get_purchase_url() {
        return self::PRO_PURCHASE_URL;
    }

    /**
     * Render the Upgrade Banner for Lite version dashboards.
     * This safely informs users of premium features without locking included code.
     * * @param string $feature_name Optional name of the premium feature.
     * @param bool   $block_content Unused in Lite, kept for signature compatibility.
     */

    public static function render_upgrade_banner($feature_name = '', $block_content = true) {
        
        // If the Pro Add-on is active, it will hook into this filter and return true, hiding the upsell.
        if ( apply_filters( 'kopor_is_pro_active', false ) ) {
            return;
        }

        if ($feature_name) {
            /* translators: %s: Feature name */
            $title = sprintf(esc_html__('%s is a Pro Feature', 'kosubmit-portal-lite'), $feature_name);
        } else {
            $title = esc_html__('Upgrade to Pro', 'kosubmit-portal-lite');
        }
            
        $message = esc_html__('Unlock Multi-Form Workflows, QuickBooks integration, full customization, and advanced email notifications.', 'kosubmit-portal-lite');
        
        ?>
        <div class="kopor-pro-banner" style="background: #fff; border-left: 4px solid #c7ae6a; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div class="kopor-pro-content">
                <h3 style="margin-top: 0; color: #c7ae6a;"><?php echo esc_html($title); ?></h3>
                <p style="font-size: 14px; color: #555;"><?php echo esc_html($message); ?></p>
            </div>
            <div class="kopor-pro-action" style="margin-top: 15px;">
                <a href="<?php echo esc_url(self::PRO_PURCHASE_URL); ?>" target="_blank" class="kopor-btn kopor-btn-primary" style="background: #c7ae6a; border-color: #b39b5b; color: #fff;">
                    <?php esc_html_e('Get Pro Access', 'kosubmit-portal-lite'); ?>
                </a>
            </div>
        </div>
        <?php
    }
}